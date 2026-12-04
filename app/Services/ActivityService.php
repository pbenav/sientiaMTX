<?php

// SPDX-License-Identifier: AGPL-3.0-or-later
// Copyright (c) 2022-2026 pbenav <info@sientia.com>

namespace App\Services;

use App\Models\Activity;
use App\Models\ActivityAssignment;
use App\Models\ActivityAttachment;
use App\Models\ActivityHistory;
use App\Models\Team;
use App\Models\TeamFolder;
use App\Models\User;
use App\Models\Group;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Http\UploadedFile;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

/**
 * Servicio central de Actividades.
 *
 * Toda la lógica de negocio pasa por aquí.
 * Ningún controlador hace queries directas a la tabla activities.
 *
 * Registro automático de historial en cada operación.
 */
class ActivityService
{
    // ─── Creación ─────────────────────────────────────────────────────────────

    /**
     * Crea una actividad de cualquier tipo con toda su infraestructura.
     *
     * @param  Team   $team       Equipo propietario
     * @param  string $type       Tipo: task | document | note | link | decision | meeting | reminder
     * @param  array  $data       Datos validados del formulario
     * @param  array  $files      Archivos adjuntos (UploadedFile[])
     * @return Activity
     */
    public function create(Team $team, string $type, array $data, array $files = [], ?string $driveAttachmentsJson = null): Activity
    {
        // Fallback: Asegurar que los campos del primer capítulo no se pierdan
        if (request()->has('metadata.chapter_title') && empty($data['metadata']['chapter_title'])) {
            $data['metadata']['chapter_title'] = request()->input('metadata.chapter_title');
        }
        if (request()->has('metadata.chapter_content') && empty($data['metadata']['chapter_content'])) {
            $data['metadata']['chapter_content'] = request()->input('metadata.chapter_content');
        }

        return DB::transaction(function () use ($team, $type, $data, $files, $driveAttachmentsJson) {
            $visibility = $data['visibility'] ?? 'private';
            if (!empty($data['folder_id'])) {
                $folder = TeamFolder::where('team_id', $team->id)->find($data['folder_id']);
                if ($folder && $folder->isPrivate()) {
                    $visibility = 'private';
                }
            }

            $initialStatus = $this->buildInitialStatus($type, $data);
            $builtMetadata = $this->buildMetadata($type, $data);
            $scheduledDate = $data['scheduled_date'] ?? null;
            $dueDate = $data['due_date'] ?? null;
            $progressPct = $data['progress_percentage'] ?? 0;

            if ($type === 'allowance') {
                $resolvedDates = \App\Models\Activities\AllowanceActivity::resolveScheduleDates($builtMetadata);
                if ($resolvedDates['scheduled_date']) {
                    $scheduledDate = $resolvedDates['scheduled_date'];
                }
                if ($resolvedDates['due_date']) {
                    $dueDate = $resolvedDates['due_date'];
                }
                $stVal = $initialStatus['value'] ?? 'pending';
                $progressPct = match ($stVal) {
                    'paid', 'cancelled' => 100,
                    'submitted'         => 50,
                    default             => 0,
                };
            }

            $activity = new Activity([
                'type'                => $type,
                'title'               => $data['title'],
                'description'         => $data['description'] ?? null,
                'status'              => $initialStatus,
                'metadata'            => $builtMetadata,
                'visibility'          => $visibility,
                'due_date'            => $dueDate,
                'scheduled_date'      => $scheduledDate,
                'original_due_date'   => $dueDate,
                'priority'            => $data['priority'] ?? 'medium',
                'auto_priority'       => $data['auto_priority'] ?? false,
                'progress_percentage' => $progressPct,
                'parent_id'           => $data['parent_id'] ?? null,
                'expediente_id'       => $data['expediente_id'] ?? null,
                'folder_id'           => $data['folder_id'] ?? null,
                'circuit_template_id' => $data['circuit_template_id'] ?? null,
                'is_template'         => $data['is_template'] ?? false,
                'kanban_column_id'    => $data['kanban_column_id'] ?? null,
                'kanban_order'        => $data['kanban_order'] ?? null,
                'matrix_order'        => $data['matrix_order'] ?? null,
            ]);
            $activity->team_id = $team->id;
            $activity->created_by_id = auth()->id();
            $activity->save();

            // Si se solicitó iniciar tramitación de circuito inmediatamente
            if (!empty($data['start_circuit_now'])) {
                $circuitTemplate = !empty($activity->circuit_template_id)
                    ? \App\Models\CircuitTemplate::where('team_id', $team->id)->find($activity->circuit_template_id)
                    : null;
                try {
                    app(\App\Services\Circuits\CircuitExecutionService::class)->startCircuit(
                        $activity,
                        $circuitTemplate,
                        auth()->user(),
                        ['title' => 'Tramitación: ' . $activity->title]
                    );
                } catch (\Throwable $e) {
                    \Illuminate\Support\Facades\Log::warning("No se pudo iniciar circuito automáticamente: " . $e->getMessage());
                }
            }

            // Determinar si es Plan Maestro a partir de properties dinámicas o datos directos
            $assignmentMode = $data['assignment_mode'] ?? data_get($activity->metadata, 'assignment_mode', 'shared');
            if ($type === 'task' && $assignmentMode === 'distributed') {
                $activity->update(['is_template' => true]);
            }

            // Asignaciones
            $assignedUserIds = [];
            if (!empty($data['assigned_to']) || !empty($data['assigned_groups'])) {
                $assignedUserIds = $this->syncAssignments($activity, $data);
            }

            // Adjuntos
            if (!empty($files)) {
                $this->handleAttachments($activity, $files);
            }
            if (request()->hasFile('receipt_files')) {
                $this->handleAttachments(
                    $activity,
                    request()->file('receipt_files'),
                    'receipt',
                    request()->input('receipt_type'),
                    request()->filled('receipt_amount') ? (float) request()->input('receipt_amount') : null,
                    request()->input('receipt_label')
                );
            }
            if (request()->hasFile('accreditation_files')) {
                $this->handleAttachments(
                    $activity,
                    request()->file('accreditation_files'),
                    'accreditation',
                    request()->input('accreditation_type'),
                    null,
                    request()->input('accreditation_label')
                );
            }
            \Illuminate\Support\Facades\Log::info("ActivityService@create: driveAttachmentsJson received = ", ['json' => $driveAttachmentsJson]);
            if (!empty($driveAttachmentsJson)) {
                $this->handleDriveAttachments($activity, $driveAttachmentsJson);
            }

            // Etiquetas
            if (!empty($data['tags'])) {
                $this->syncTags($activity, $data['tags']);
            }

            // Si se ha asignado a columna Kanban pero no hay order, lo ponemos al final
            if ($activity->kanban_column_id && !$activity->kanban_order) {
                $maxOrder = Activity::where('kanban_column_id', $activity->kanban_column_id)->max('kanban_order') ?? 0;
                $activity->update(['kanban_order' => $maxOrder + 1]);
            }

            $this->recordHistory($activity, auth()->user(), 'created', null, $activity->toArray());

            if ($activity->is_template && $activity->type === 'task') {
                $this->syncDistributedInstances($activity, $assignedUserIds, $data);
            }

            if ($activity->auto_priority && method_exists($activity, 'updateAutoPriority')) {
                $activity->updateAutoPriority();
            }

            $this->notifyGuests($activity);

            $freshActivity = $activity->fresh();
            app(\App\Services\MentionNotificationService::class)->notifyActivityMentions($freshActivity, null, auth()->user());

            if ($freshActivity->type === 'allowance'
                && class_exists(\App\Jobs\SyncAllowanceWithCth::class)
                && !\App\Jobs\SyncAllowanceWithCth::$suppressOutbound
            ) {
                \App\Jobs\SyncAllowanceWithCth::dispatch($freshActivity->id);
            }

            return $freshActivity;
        });
    }

    // ─── Actualización ────────────────────────────────────────────────────────

    public function update(Activity $activity, array $data, array $files = [], ?string $driveAttachmentsJson = null): Activity
    {
        return DB::transaction(function () use ($activity, $data, $files, $driveAttachmentsJson) {
            $oldValues = $activity->toArray();

            $fillable = [
                'title', 'description', 'visibility', 'due_date', 'scheduled_date',
                'priority', 'auto_priority', 'progress_percentage',
                'parent_id', 'expediente_id', 'folder_id', 'circuit_template_id', 'is_template',
                'kanban_column_id', 'kanban_order', 'matrix_order',
            ];

            $updateData = array_intersect_key($data, array_flip($fillable));

            // Status
            if (!empty($data['status'])) {
                $updateData['status'] = is_array($data['status'])
                    ? $data['status']
                    : ['value' => $data['status']];
            }

            // Metadata: merge parcial de campos específicos del tipo
            // Recargamos el modelo para tener los datos más recientes de la BD
            // (ej. capítulos agregados vía modal antes de guardar)
            $activity->refresh();
            $previousMeta = $activity->metadata ?? [];
            $newMetadata = $this->buildMetadata($activity->type, $data, true);
            $shouldResetAgreementDrafts = false;

            if (!empty($newMetadata) || !empty($data['metadata'])) {
                $mergedMeta = array_merge(
                    $previousMeta,
                    $data['metadata'] ?? [],
                    $newMetadata
                );

                // Normalizar y proteger configuración de documento objeto de firma en acuerdos
                if ($activity->type === 'agreement' && isset($data['metadata']['signature_source'])) {
                    $hasMemberSig = collect($previousMeta['member_signatures'] ?? [])->contains(fn($s) => !empty($s['signed_at']));
                    $hasGuestSig  = collect($previousMeta['guests'] ?? [])->contains(fn($g) => !empty($g['signed_at']));

                    if ($hasMemberSig || $hasGuestSig) {
                        // Proteger si ya existen firmas
                        $mergedMeta['signature_source'] = $previousMeta['signature_source'] ?? 'generated';
                        $mergedMeta['source_attachment_ids'] = $previousMeta['source_attachment_ids'] ?? [];
                        if (isset($previousMeta['source_attachments_info'])) {
                            $mergedMeta['source_attachments_info'] = $previousMeta['source_attachments_info'];
                        } else {
                            unset($mergedMeta['source_attachments_info']);
                        }
                    } else {
                        $source = $data['metadata']['signature_source'] === 'attachments' ? 'attachments' : 'generated';
                        if ($source === 'attachments') {
                            $signableSvc = app(\App\Services\SignableAttachmentService::class);
                            $rawIds = $data['metadata']['source_attachment_ids'] ?? [];
                            $validModels = $signableSvc->resolveSelectedModels($activity, is_array($rawIds) ? $rawIds : []);

                            if ($validModels->isNotEmpty()) {
                                $mergedMeta['signature_source'] = 'attachments';
                                $mergedMeta['source_attachment_ids'] = $validModels->pluck('id')->map(fn($v) => (int) $v)->values()->all();
                                $mergedMeta['source_attachments_info'] = $validModels->map(fn($att) => [
                                    'id'        => (int) $att->id,
                                    'file_name' => (string) ($att->file_name ?? 'documento.pdf'),
                                    'origin'    => $signableSvc->detectOrigin($att),
                                ])->values()->all();
                            } else {
                                $mergedMeta['signature_source'] = 'generated';
                                $mergedMeta['source_attachment_ids'] = [];
                                unset($mergedMeta['source_attachments_info']);
                            }
                        } else {
                            $mergedMeta['signature_source'] = 'generated';
                            $mergedMeta['source_attachment_ids'] = [];
                            unset($mergedMeta['source_attachments_info']);
                        }

                        $prevSource = $previousMeta['signature_source'] ?? 'generated';
                        $prevIds = array_map('intval', $previousMeta['source_attachment_ids'] ?? []);
                        $newIds = array_map('intval', $mergedMeta['source_attachment_ids'] ?? []);
                        if ($prevSource !== $mergedMeta['signature_source'] || $prevIds !== $newIds) {
                            $shouldResetAgreementDrafts = true;
                        }
                    }
                }

                if ($activity->type === 'allowance') {
                    $resolvedDates = \App\Models\Activities\AllowanceActivity::resolveScheduleDates($mergedMeta);
                    if ($resolvedDates['scheduled_date']) {
                        $updateData['scheduled_date'] = $resolvedDates['scheduled_date'];
                    }
                    if ($resolvedDates['due_date']) {
                        $updateData['due_date'] = $resolvedDates['due_date'];
                    }
                    if (isset($updateData['status']['value'])) {
                        $updateData['progress_percentage'] = match ($updateData['status']['value']) {
                            'paid', 'cancelled' => 100,
                            'submitted'         => 50,
                            default             => 0,
                        };
                    }
                }

                $updateData['metadata'] = $mergedMeta;
            }

            $activity->update($updateData);

            if ($shouldResetAgreementDrafts) {
                $oldDrafts = $activity->attachments()
                    ->where('mime_type', 'application/pdf')
                    ->where('file_name', 'like', 'Acuerdo_%')
                    ->where('file_name', 'not like', 'Recibo_Firma_Acuerdo_%')
                    ->where('file_path', 'not like', '%/signed/%')
                    ->get();

                foreach ($oldDrafts as $old) {
                    \Illuminate\Support\Facades\Storage::disk($old->disk)->delete($old->file_path);
                    $old->delete();
                }
            }

            $assignmentMode = $data['assignment_mode'] ?? data_get($activity->metadata, 'assignment_mode');
            if ($activity->type === 'task' && $assignmentMode !== null) {
                if ($assignmentMode === 'distributed' && !$activity->is_template) {
                    $activity->update(['is_template' => true]);
                } elseif ($assignmentMode === 'shared' && $activity->is_template) {
                    $activity->update(['is_template' => false]);
                }
            }

            if (isset($updateData['status'])) {
                $newStatus = data_get($updateData, 'status.value');
                $oldStatus = data_get($oldValues, 'status.value');

                if ($newStatus === 'completed') {
                    $this->cascadeCompletion($activity);
                    $activity->notifyCoordinatorsIfCompleted();
                } elseif ($newStatus === 'blocked' && $oldStatus !== 'blocked') {
                    $activity->notifyCreatorAndCoordinators(new \App\Notifications\TaskBlockedNotification($activity, auth()->user()));
                }
            }

            $oldProgress = (int) ($oldValues['progress_percentage'] ?? 0);
            $newProgress = (int) ($updateData['progress_percentage'] ?? $oldProgress);

            if ($newProgress >= 50 && $oldProgress < 50) {
                 $activity->notifyCreatorAndCoordinators(new \App\Notifications\TaskEventNotification($activity, 'milestone_50'));
            }
            if ($newProgress >= 75 && $oldProgress < 75) {
                 $activity->notifyCreatorAndCoordinators(new \App\Notifications\TaskEventNotification($activity, 'milestone_75'));
            }

            $assignedUserIds = [];
            if (array_key_exists('assigned_to', $data) || array_key_exists('assigned_groups', $data)) {
                $assignedUserIds = $this->syncAssignments($activity, $data);
            } else {
                $assignedUserIds = $this->getUniqueAssignedUserIds($activity);
            }

            if (!empty($files)) {
                $this->handleAttachments($activity, $files);
            }
            if (!empty($driveAttachmentsJson)) {
                $this->handleDriveAttachments($activity, $driveAttachmentsJson);
            }

            if (array_key_exists('tags', $data)) {
                $this->syncTags($activity, $data['tags'] ?? []);
            }

            $this->recordHistory($activity, auth()->user(), 'updated', $oldValues, $activity->fresh()->toArray());

            if ($activity->is_template && $activity->type === 'task') {
                $this->syncDistributedInstances($activity, $assignedUserIds, $data);
            } elseif (!$activity->is_template && data_get($oldValues, 'is_template') === true && $activity->type === 'task') {
                $activity->children()
                    ->where('is_template', false)
                    ->where(function($q) {
                        $q->whereNull('metadata->is_occurrence')
                          ->orWhere('metadata->is_occurrence', false);
                    })
                    ->each(fn($c) => $c->delete());
            }

            if ($activity->auto_priority && method_exists($activity, 'updateAutoPriority')) {
                $activity->updateAutoPriority();
            }

            // Si se solicitó iniciar tramitación de circuito inmediatamente
            if (!empty($data['start_circuit_now']) && !$activity->isInCircuit) {
                $circuitTemplate = !empty($activity->circuit_template_id)
                    ? \App\Models\CircuitTemplate::where('team_id', $activity->team_id)->find($activity->circuit_template_id)
                    : null;
                try {
                    app(\App\Services\Circuits\CircuitExecutionService::class)->startCircuit(
                        $activity,
                        $circuitTemplate,
                        auth()->user(),
                        ['title' => 'Tramitación: ' . $activity->title]
                    );
                } catch (\Throwable $e) {
                    \Illuminate\Support\Facades\Log::warning("No se pudo iniciar circuito en update: " . $e->getMessage());
                }
            }

            $this->notifyGuests($activity);

            $freshActivity = $activity->fresh();
            app(\App\Services\MentionNotificationService::class)->notifyActivityMentions($freshActivity, $oldValues, auth()->user());

            if ($freshActivity->type === 'allowance'
                && class_exists(\App\Jobs\SyncAllowanceWithCth::class)
                && !\App\Jobs\SyncAllowanceWithCth::$suppressOutbound
            ) {
                \App\Jobs\SyncAllowanceWithCth::dispatch($freshActivity->id);
            }

            return $freshActivity;
        });
    }

    // ─── Estado ───────────────────────────────────────────────────────────────

    public function changeStatus(Activity $activity, string $statusValue): Activity
    {
        $oldStatus = $activity->status;
        $activity->update(['status' => ['value' => $statusValue]]);

        $this->recordHistory($activity, auth()->user(), 'status_changed', $oldStatus, ['value' => $statusValue]);

        if ($statusValue === 'completed') {
            $this->cascadeCompletion($activity);
            $activity->notifyCoordinatorsIfCompleted();
        } elseif ($statusValue === 'blocked' && (!isset($oldStatus['value']) || $oldStatus['value'] !== 'blocked')) {
            $activity->notifyCreatorAndCoordinators(new \App\Notifications\TaskBlockedNotification($activity, auth()->user()));
        }

        return $activity->fresh();
    }

    // ─── Archivo/Restauración ─────────────────────────────────────────────────

    public function archive(Activity $activity): void
    {
        $activity->update(['is_archived' => true]);
        $this->recordHistory($activity, auth()->user(), 'archived');
    }

    public function unarchive(Activity $activity): void
    {
        $activity->update(['is_archived' => false]);
        $this->recordHistory($activity, auth()->user(), 'unarchived');
    }

    // ─── Eliminación ──────────────────────────────────────────────────────────

    public function delete(Activity $activity): void
    {
        DB::transaction(function () use ($activity) {
            $this->recordHistory($activity, auth()->user(), 'deleted');

            // Delete remote Google items to prevent orphans (solo si somos los dueños del evento)
            try {
                if ($activity->google_task_id || $activity->google_calendar_event_id) {
                    $googleService = app(\App\Services\GoogleService::class);
                    $user = auth()->user();
                    if ($user && $googleService->setTokenForUser($user, $activity->team_id)) {
                        if ($activity->google_task_id && $activity->google_task_list_id) {
                            $googleService->deleteTask($activity->google_task_list_id, $activity->google_task_id);
                        }
                        $isExternalEvent = data_get($activity->metadata, 'google_is_organizer') === false
                            || data_get($activity->metadata, 'is_external_event') === true;

                        if ($activity->google_calendar_event_id && !$isExternalEvent) {
                            $googleService->deleteEvent($activity->google_calendar_event_id, $activity->google_calendar_id ?? 'primary');
                        }
                    }
                }
            } catch (\Exception $e) {
                \Illuminate\Support\Facades\Log::error('Error deleting remote Google events during Activity delete: ' . $e->getMessage());
            }

            // Cascade delete children
            $activity->children()->each(function (Activity $child) {
                $this->delete($child);
            });

            $activity->delete();
        });
    }

    public function restore(Activity $activity): void
    {
        DB::transaction(function () use ($activity) {
            $activity->restore();
            $this->recordHistory($activity, auth()->user(), 'restored');

            // Cascade restore children
            $activity->children()->withTrashed()->whereNotNull('deleted_at')->each(function (Activity $child) {
                $this->restore($child);
            });
        });
    }

    // ─── Asignaciones ─────────────────────────────────────────────────────────

    public function syncAssignments(Activity $activity, array $data): array
    {
        $assignedBy  = auth()->id();
        $assignedAt  = now();
        $userIds     = $data['assigned_to'] ?? [];
        $groupIds    = $data['assigned_groups'] ?? [];

        // 1. Obtener asignaciones actuales (solo directas, sin expandir grupos todavía)
        $currentAssignments = $activity->assignments()->get();
        $currentUserIds = $currentAssignments->whereNotNull('user_id')->pluck('user_id')->toArray();
        $currentGroupIds = $currentAssignments->whereNotNull('group_id')->pluck('group_id')->toArray();

        // 2. Calcular diferencias
        $userIdsToAdd = array_diff($userIds, $currentUserIds);
        $userIdsToRemove = array_diff($currentUserIds, $userIds);
        $groupIdsToAdd = array_diff($groupIds, $currentGroupIds);
        $groupIdsToRemove = array_diff($currentGroupIds, $groupIds);

        // 3. Eliminar los que ya no están asignados
        if (!empty($userIdsToRemove)) {
            $activity->assignments()->whereIn('user_id', $userIdsToRemove)->delete();
        }
        if (!empty($groupIdsToRemove)) {
            $activity->assignments()->whereIn('group_id', $groupIdsToRemove)->delete();
        }

        // 4. Agregar nuevas asignaciones (manteniendo las viejas intactas)
        foreach ($userIdsToAdd as $userId) {
            \App\Models\ActivityAssignment::create([
                'activity_id'    => $activity->id,
                'user_id'        => $userId,
                'group_id'       => null,
                'assigned_by_id' => $assignedBy,
                'assigned_at'    => $assignedAt,
            ]);
        }

        foreach ($groupIdsToAdd as $groupId) {
            \App\Models\ActivityAssignment::create([
                'activity_id'    => $activity->id,
                'user_id'        => null,
                'group_id'       => $groupId,
                'assigned_by_id' => $assignedBy,
                'assigned_at'    => $assignedAt,
            ]);
        }

        // 5. Expandir grupos para notificaciones
        $notifyUserIds = collect($userIds);
        foreach ($groupIds as $groupId) {
            $group = $activity->team->groups()->find($groupId);
            if ($group) {
                $notifyUserIds = $notifyUserIds->merge($group->users->pluck('id'));
            }
        }
        $uniqueNotifyUserIds = $notifyUserIds->unique()->toArray();

        $isDistributedPlan = ($activity->is_template && $activity->type === 'task');

        if (!$isDistributedPlan) {
            // Calcular usuarios realmente nuevos (que no estaban en grupos ni asignados directos)
            $previousNotifyUserIds = collect($currentUserIds);
            foreach ($currentGroupIds as $groupId) {
                $group = $activity->team->groups()->find($groupId);
                if ($group) {
                    $previousNotifyUserIds = $previousNotifyUserIds->merge($group->users->pluck('id'));
                }
            }

            $newUserIdsToNotify = array_diff($uniqueNotifyUserIds, $previousNotifyUserIds->unique()->toArray());

            foreach ($newUserIdsToNotify as $userId) {
                if ($userId && $userId !== $assignedBy) {
                    try {
                        \App\Models\User::find($userId)?->notify(new \App\Notifications\TaskAssignedNotification($activity, auth()->user()));
                    } catch (\Exception $e) {
                        \Log::error("Failed to send TaskAssignedNotification: " . $e->getMessage());
                    }
                }
            }
        }

        $this->recordHistory($activity, auth()->user(), 'assigned', null, compact('userIds', 'groupIds'));

        return $uniqueNotifyUserIds;
    }

    protected function getUniqueAssignedUserIds(Activity $activity): array
    {
        $userIds = $activity->assignedTo->pluck('id');
        foreach ($activity->assignedGroups as $group) {
            $userIds = $userIds->merge($group->users->pluck('id'));
        }
        return $userIds->unique()->toArray();
    }

    protected function syncDistributedInstances(Activity $parent, array $userIds, array $data): void
    {
        $existingInstances = $parent->children()
            ->where('is_template', false)
            ->where(function($q) {
                $q->whereNull('metadata->is_occurrence')
                  ->orWhere('metadata->is_occurrence', false)
                  ->orWhere('metadata->is_occurrence', 'false');
            })
            ->get();

        $existingUserIds = [];
        foreach ($existingInstances as $instance) {
            // Buscamos a quién pertenece esta instancia usando metadata para ser más fiables,
            // o recurrimos al primer assignment si es legacy.
            $assignedUserId = data_get($instance->metadata, 'distributed_user_id')
                ?? $instance->assignments()->whereNotNull('user_id')->first()?->user_id;

            if ($assignedUserId) {
                $existingUserIds[$assignedUserId] = $instance;
            }
        }

        $userIdsToKeep = array_intersect(array_keys($existingUserIds), $userIds);
        $userIdsToDelete = array_diff(array_keys($existingUserIds), $userIds);

        foreach ($userIdsToDelete as $id) {
            $existingUserIds[$id]->delete();
        }

        $userIdsToCreate = array_diff($userIds, array_keys($existingUserIds));

        foreach ($userIdsToCreate as $userId) {
            $childData = $data;
            $childData['title'] = $parent->title;
            $childData['description'] = $parent->description;
            $childData['priority'] = $parent->priority;
            $childData['visibility'] = 'private';
            $childData['parent_id'] = $parent->id;
            $childData['is_template'] = false;
            $childData['assigned_to'] = [$userId];
            $childData['assigned_groups'] = [];

            $childData['metadata'] = array_merge($parent->metadata ?? [], [
                'is_distributed_instance' => true,
                'assignment_mode' => 'shared',
                'distributed_user_id' => $userId
            ]);

            $instance = new Activity([
                'type' => $parent->type,
                'title' => $childData['title'],
                'description' => $childData['description'] ?? null,
                'status' => ['value' => 'pending'],
                'metadata' => $childData['metadata'],
                'visibility' => 'private',
                'due_date' => $parent->due_date,
                'scheduled_date' => $parent->scheduled_date,
                'original_due_date' => $parent->original_due_date,
                'priority' => $parent->priority,
                'parent_id' => $parent->id,
                'expediente_id' => $parent->expediente_id,
                'is_template' => false,
            ]);
            $instance->team_id = $parent->team_id;
            $instance->created_by_id = auth()->id() ?? $parent->created_by_id;
            $instance->save();

            ActivityAssignment::create([
                'activity_id' => $instance->id,
                'user_id' => $userId,
                'assigned_by_id' => auth()->id() ?? $parent->created_by_id,
                'assigned_at' => now(),
            ]);

            if (!empty($data['tags'])) {
                $this->syncTags($instance, $data['tags']);
            }

            if ((int)$userId !== (int)auth()->id()) {
                try {
                    \App\Models\User::find($userId)?->notify(new \App\Notifications\TaskAssignedNotification($instance, auth()->user()));
                } catch (\Exception $e) {
                    \Log::error("Failed to notify user for distributed instance: " . $e->getMessage());
                }
            }
        }

        foreach ($userIdsToKeep as $id) {
            $instance = $existingUserIds[$id];
            $instance->update([
                'title' => $parent->title,
                'description' => $parent->description,
                'priority' => $parent->priority,
                'due_date' => $parent->due_date,
                'scheduled_date' => $parent->scheduled_date,
                'expediente_id' => $parent->expediente_id,
            ]);
            $meta = array_merge($instance->metadata ?? [], [
                'skills_required' => $parent->metadata['skills_required'] ?? [],
                'cognitive_load' => $parent->metadata['cognitive_load'] ?? 1,
            ]);
            $instance->update(['metadata' => $meta]);
        }
    }

    // ─── Adjuntos ─────────────────────────────────────────────────────────────

    public function handleAttachments(Activity $activity, array $files, string $category = 'attachment', ?string $receiptType = null, ?float $amount = null, ?string $label = null): array
    {
        $created = [];
        foreach ($files as $file) {
            if (!$file instanceof UploadedFile) continue;

            $path = $file->store("activities/{$activity->id}", 'local');
            $sha256 = @hash_file('sha256', $file->getRealPath()) ?: null;

            $normalizedCat = in_array($category, ['receipt', 'accreditation', 'attachment'], true)
                ? $category
                : 'attachment';

            $created[] = ActivityAttachment::create([
                'activity_id'    => $activity->id,
                'uploaded_by_id' => auth()->id(),
                'file_name'      => $file->getClientOriginalName(),
                'file_path'      => $path,
                'disk'           => 'local',
                'mime_type'      => $file->getMimeType(),
                'file_size'      => $file->getSize(),
                'label'          => $label,
                'category'       => $normalizedCat,
                'receipt_type'   => in_array($normalizedCat, ['receipt', 'accreditation'], true) ? $receiptType : null,
                'amount'         => $normalizedCat === 'receipt' ? $amount : null,
                'sha256'         => $sha256,
            ]);
        }

        return $created;
    }

    public function handleDriveAttachments(Activity $activity, ?string $driveAttachmentsJson): void
    {
        if (empty($driveAttachmentsJson)) return;

        $driveFiles = json_decode($driveAttachmentsJson, true);
        if (is_array($driveFiles)) {
            foreach ($driveFiles as $file) {
                ActivityAttachment::create([
                    'activity_id'    => $activity->id,
                    'uploaded_by_id' => auth()->id(),
                    'file_name'      => $file['name'] ?? 'Google Drive File',
                    'file_path'      => $file['webViewLink'] ?? "https://drive.google.com/file/d/" . ($file['id'] ?? '') . "/view",
                    'disk'           => 'google_drive',
                    'mime_type'      => $file['mimeType'] ?? 'application/octet-stream',
                    'file_size'      => $file['size'] ?? 0,
                ]);
            }
        }
    }

    public function deleteAttachment(ActivityAttachment $attachment): void
    {
        if (Storage::disk($attachment->disk)->exists($attachment->file_path)) {
            Storage::disk($attachment->disk)->delete($attachment->file_path);
        }
        $attachment->delete();
    }

    // ─── Etiquetas ────────────────────────────────────────────────────────────

    public function syncTags(Activity $activity, array $tags): void
    {
        $activity->tags()->delete();

        foreach (array_unique($tags) as $tag) {
            if (empty(trim($tag))) continue;
            $activity->tags()->create([
                'tag'       => Str::lower(trim($tag)),
                'color_hex' => '#6b7280',
            ]);
        }
    }

    // ─── Búsqueda ─────────────────────────────────────────────────────────────

    /**
     * Query base filtrada y ordenada, lista para paginar.
     */
    public function search(Team $team, array $filters = [], string $sort = 'due_date', string $dir = 'asc'): Builder
    {
        $user = auth()->user();
        $isManager = $team->isManager($user);

        $query = Activity::byTeam($team->id)
            ->active()
            ->with([
                'creator', 'assignedTo', 'kanbanColumn', 'tags', 'assignedGroups', 'expediente', 'assignedUser', 'skills', 'parent', 'folder',
                'appointment.visitor', 'appointment.service',
                'children' => function($q) use ($user, $isManager) {
                    $q->where('is_archived', false)
                      ->orderBy('created_at')
                      ->visibleTo($user, $isManager);
                }
            ]);

        // Visibilidad y Control de Jerarquía
        if ($isManager) {
            // GESTIÓN: Ven todo excepto lo que sea estrictamente 'private' de otros usuarios.
            $query->where(function ($q) use ($user) {
                $q->where('visibility', '!=', 'private')
                  ->orWhere('created_by_id', $user->id)
                  ->orWhereHas('assignedTo', fn($s) => $s->where('users.id', $user->id))
                  ->orWhereHas('assignedGroups', fn($s) => $s->whereHas('users', fn($u) => $u->where('users.id', $user->id)))
                  ->orWhereExists(function ($sub) use ($user) {
                      $sub->select(\DB::raw(1))
                          ->from('activity_task_mapping')
                          ->join('task_assignments', 'activity_task_mapping.task_id', '=', 'task_assignments.task_id')
                          ->whereColumn('activity_task_mapping.activity_id', 'activities.id')
                          ->where(function ($a) use ($user) {
                              $a->where('task_assignments.user_id', $user->id)
                                ->orWhereExists(function ($g) use ($user) {
                                    $g->select(\DB::raw(1))
                                      ->from('group_user')
                                      ->whereColumn('group_user.group_id', 'task_assignments.group_id')
                                      ->where('group_user.user_id', $user->id);
                                });
                          });
                  });
            });
        } else {
            // EJECUCIÓN (Miembros): Ven su trabajo asignado, lo que han creado, actividades públicas, o padres de tareas hijas asignadas.
            $query->where(function ($q) use ($user) {
                $q->where('created_by_id', $user->id)
                  ->orWhere(function ($subq) {
                    $subq->where('visibility', 'public')
                         ->whereDoesntHave('assignedTo')
                         ->whereDoesntHave('assignedGroups');
                  })
                  ->orWhereHas('assignedTo', fn($s) => $s->where('users.id', $user->id))
                  ->orWhereHas('assignedGroups', fn($s) => $s->whereHas('users', fn($u) => $u->where('users.id', $user->id)))
                  ->orWhereExists(function ($sub) use ($user) {
                    $sub->select(\DB::raw(1))
                        ->from('activity_task_mapping')
                        ->join('task_assignments', 'activity_task_mapping.task_id', '=', 'task_assignments.task_id')
                        ->whereColumn('activity_task_mapping.activity_id', 'activities.id')
                        ->where(function ($a) use ($user) {
                            $a->where('task_assignments.user_id', $user->id)
                              ->orWhereExists(function ($g) use ($user) {
                                  $g->select(\DB::raw(1))
                                    ->from('group_user')
                                    ->whereColumn('group_user.group_id', 'task_assignments.group_id')
                                    ->where('group_user.user_id', $user->id);
                              });
                        });
                  })
                  ->orWhereHas('children', function ($sub) use ($user) {
                      $sub->whereHas('assignedTo', fn($s) => $s->where('users.id', $user->id))
                          ->orWhereHas('assignedGroups', fn($ag) => $ag->whereHas('users', fn($u) => $u->where('users.id', $user->id)));
                  });
            });
        }

        // Respetar jerarquía en el listado general: solo mostrar las actividades principales (padres)
        // o las instancias directas de una plantilla maestra (que actúan como padres de las subtareas distribuidas).
        // A MENOS que hayan filtrado explícitamente para ver instancias.
        if (($filters['template_type'] ?? '') !== 'instance') {
            $query->where(function ($q) {
                $q->whereNull('parent_id')
                  ->orWhere('is_template', true);
            });
        }

        // Filtros
        if (!empty($filters['type'])) {
            is_array($filters['type'])
                ? $query->ofTypes($filters['type'])
                : $query->ofType($filters['type']);
        }

        if (!empty($filters['status'])) {
            is_array($filters['status']) ? $query->whereIn('status->value', $filters['status']) : $query->where('status->value', $filters['status']);
        } elseif (empty($filters['archived']) && session('hide_completed_tasks', true)) {
            $query->activeOnly();
        }

        if (!empty($filters['priority'])) {
            $query->where('priority', $filters['priority']);
        }

        if (!empty($filters['expediente_id'])) {
            $query->where('expediente_id', $filters['expediente_id']);
        }

        if (!empty($filters['due_from'])) {
            $query->where('due_date', '>=', $filters['due_from']);
        }

        if (!empty($filters['due_to'])) {
            $query->where('due_date', '<=', $filters['due_to']);
        }

        if (!empty($filters['tag'])) {
            $query->whereHas('tags', fn($q) => $q->where('tag', Str::lower($filters['tag'])));
        }

        if (!empty($filters['assigned_to'])) {
            $query->whereHas('assignedTo', fn($q) => $q->where('users.id', $filters['assigned_to']));
        }

        if (!empty($filters['skill_id'])) {
            $query->where(function($q) use ($filters) {
                $q->whereJsonContains('metadata->skill_id', (int)$filters['skill_id'])
                  ->orWhereHas('skills', fn($s) => $s->where('skills.id', $filters['skill_id']));
            });
        }

        if (!empty($filters['template_type'])) {
            if ($filters['template_type'] === 'template') {
                $query->where('is_template', true);
            } elseif ($filters['template_type'] === 'instance') {
                $query->where('is_template', false)->whereNotNull('parent_id');
            } elseif ($filters['template_type'] === 'normal') {
                $query->where('is_template', false)->whereNull('parent_id');
            }
        }

        if (!empty($filters['search'])) {
            $term = '%' . $filters['search'] . '%';
            $query->where(function($q) use ($term) {
                $q->where('title', 'like', $term)
                  ->orWhere('description', 'like', $term)
                  ->orWhereHas('children', function($subq) use ($term) {
                      $subq->where('title', 'like', $term)
                           ->orWhere('description', 'like', $term);
                  });
            });
        }

        if (!empty($filters['archived'])) {
            $query->archived();
        }

        if (!empty($filters['appointments'])) {
            if ($filters['appointments'] === 'hide' || $filters['appointments'] === 'exclude') {
                $query->whereNotAppointmentActivity();
            } elseif ($filters['appointments'] === 'only') {
                $query->whereAppointmentActivity();
            }
            // Si es 'all', no se filtra citas (se devuelven actividades y citas combinadas)
        } else {
            // Por defecto (modo Citas: Agrupadas): el paginador principal lista solo actividades regulares
            // Las citas se contabilizan y muestran agrupadas aparte en la página 1.
            $query->whereNotAppointmentActivity();
        }

        // Ordenación
        $allowedSorts = ['due_date', 'scheduled_date', 'priority', 'title', 'created_at', 'progress_percentage'];
        if (in_array($sort, $allowedSorts)) {
            if ($sort === 'priority') {
                $dirRaw = $dir === 'desc' ? 'DESC' : 'ASC';
                $query->orderByRaw("FIELD(priority, 'critical', 'high', 'medium', 'low') $dirRaw")
                      ->orderBy('created_at', 'desc');
            } else {
                $query->orderBy($sort, $dir === 'desc' ? 'desc' : 'asc');
            }
        } else {
            $query->orderByRaw("FIELD(priority, 'critical', 'high', 'medium', 'low') ASC")
                  ->orderBy('created_at', 'desc');
        }

        return $query;
    }

    public function paginate(Team $team, array $filters = [], int $perPage = 20, string $sort = 'due_date', string $dir = 'asc'): LengthAwarePaginator
    {
        return $this->search($team, $filters, $sort, $dir)->paginate($perPage);
    }

    /**
     * Cuenta el total de citas previas que aplican a los filtros dados.
     */
    public function countAppointments(Team $team, array $filters = []): int
    {
        $aptFilters = $filters;
        $aptFilters['appointments'] = 'only';
        unset($aptFilters['type'], $aptFilters['page'], $aptFilters['per_page']);

        return $this->search($team, $aptFilters)->count();
    }

    /**
     * Obtiene una colección limitada de citas previas agrupadas para mostrar en el desglose.
     */
    public function getGroupedAppointments(Team $team, array $filters = [], int $limit = 15, string $sort = 'due_date', string $dir = 'asc'): Collection
    {
        $aptFilters = $filters;
        $aptFilters['appointments'] = 'only';
        unset($aptFilters['type'], $aptFilters['page'], $aptFilters['per_page']);

        return $this->search($team, $aptFilters, $sort, $dir)->limit($limit)->get();
    }

    // ─── Helpers internos ─────────────────────────────────────────────────────

    protected function buildInitialStatus(string $type, array $data): array
    {
        // Si viene explícito en los datos, lo usamos
        if (!empty($data['status'])) {
            $val = is_array($data['status']) ? $data['status']['value'] : $data['status'];
            return ['value' => $val];
        }

        // Status por defecto según tipo
        return ['value' => match($type) {
            'task'     => 'pending',
            'document' => 'draft',
            'note'     => 'draft',
            'link'     => !empty($data['folder_id']) ? 'active' : 'draft',
            'agreement' => 'proposed',
            'meeting'   => 'scheduled',
            'reminder'  => 'pending',
            'allowance' => 'pending',
            default     => 'pending',
        }];
    }

    protected function buildMetadata(string $type, array $data, bool $isUpdate = false): array
    {
        // metadata base si viene del formulario
        $base = $data['metadata'] ?? [];

        // Inicialización de primer capítulo para documentos
        if (!$isUpdate && $type === 'document' && !empty($base['chapter_title'])) {
            $base['chapters'] = [
                [
                    'id' => uniqid('chap_'),
                    'title' => $base['chapter_title'],
                    'content' => $base['chapter_content'] ?? '',
                    'author_id' => auth()->id(),
                    'author_name' => auth()->user()?->name ?? 'Autor',
                    'created_at' => now()->format('Y-m-d H:i:s'),
                    'updated_at' => now()->format('Y-m-d H:i:s'),
                ]
            ];
            unset($base['chapter_title'], $base['chapter_content']);
        }

        // --- Injected Top-Level Toggles from Request ---
        if (request()->has('is_timeline_locked')) {
            $base['is_timeline_locked'] = request()->boolean('is_timeline_locked');
        } elseif (!isset($base['is_timeline_locked'])) {
            $base['is_timeline_locked'] = false;
        }

        if (request()->has('is_autoprogrammable')) {
            $base['is_autoprogrammable'] = request()->boolean('is_autoprogrammable');
        } elseif (!isset($base['is_autoprogrammable'])) {
            $base['is_autoprogrammable'] = false;
        }

        if (request()->has('autoprogram_settings')) {
            $base['autoprogram_settings'] = request()->input('autoprogram_settings');
        }


        $loader = app(\App\Services\TemplateLoader::class);
        $template = $loader->getTemplate($type);

        $specifics = [];
        if ($template && isset($template['properties'])) {
            foreach ($template['properties'] as $key => $rules) {
                if (array_key_exists($key, $data)) {
                    $specifics[$key] = $data[$key];
                } elseif (!$isUpdate && isset($rules['default']) && !array_key_exists($key, $base)) {
                    // Solo aplicar default si la clave no fue ya construida en $base
                    // (evita que defaults como chapters:[] machaquen capítulos ya inicializados)
                    $specifics[$key] = $rules['default'];
                }
            }
        }

        // Permitimos valores nulos para que el usuario pueda vaciar campos explícitamente
        if (isset($data['urgency'])) {
            $base['urgency'] = $data['urgency'];
        }

        // Compatibilidad hacia atrás si los campos de reunión vienen en primer nivel
        foreach (['modality', 'duration_minutes', 'location', 'agenda', 'post_meeting_acta'] as $meetingKey) {
            if (isset($data[$meetingKey]) && !isset($base[$meetingKey])) {
                $base[$meetingKey] = $data[$meetingKey];
            }
        }

        // Si guests se envía como cadena vacía (sentinel al borrar todos los invitados), normalizar a array vacío
        if (array_key_exists('guests', $base) && (!is_array($base['guests']) || empty($base['guests']))) {
            $base['guests'] = [];
        }

        // Selección explícita de firmantes internos en acuerdos
        if ($type === 'agreement' && !empty($base['signer_selection_configured'])) {
            $base['signer_selection_configured'] = true;
            $rawSigners = $base['signer_user_ids'] ?? [];
            $base['signer_user_ids'] = is_array($rawSigners)
                ? array_values(array_unique(array_map('intval', array_filter($rawSigners, fn($v) => $v !== null && $v !== ''))))
                : [];
        }

        // Normalizar importes de Dietas y Desplazamientos
        if ($type === 'allowance') {
            $merged = array_merge($base, $specifics);
            $defaults = \App\Models\UserAllowanceSetting::forUser(auth()->user());
            $normalized = \App\Models\Activities\AllowanceActivity::normalizeMetadataTotals($merged, $defaults);

            // Registrar fechas automáticas según estado si no estaban definidas
            $statusVal = is_array($data['status'] ?? null)
                ? ($data['status']['value'] ?? null)
                : ($data['status'] ?? null);
            if ($statusVal === 'submitted' && empty($normalized['submitted_at'])) {
                $normalized['submitted_at'] = now()->toIso8601String();
            }
            if ($statusVal === 'paid') {
                if (empty($normalized['submitted_at'])) {
                    $normalized['submitted_at'] = now()->toIso8601String();
                }
                if (empty($normalized['paid_at'])) {
                    $normalized['paid_at'] = now()->toIso8601String();
                }
            }

            return $normalized;
        }

        return array_merge($base, $specifics);
    }

    public function cascadeCompletion(Activity $parent): void
    {
        $parent->children()->whereJsonDoesntContain('status->value', 'completed')
            ->whereJsonDoesntContain('status->value', 'cancelled')
            ->each(function (Activity $child) {
                $oldStatus = $child->status;
                $oldProgress = $child->progress_percentage;

                $meta = $child->metadata ?? [];
                $meta['was_incomplete_before_parent_completion'] = true;
                $meta['original_status_before_cascade'] = $child->status_value;
                $meta['original_progress_before_cascade'] = $oldProgress;

                $child->update([
                    'status' => ['value' => 'completed'],
                    'progress_percentage' => 100,
                    'metadata' => $meta
                ]);

                // Registrar historial de auditoría
                $this->recordHistory(
                    $child,
                    auth()->user(),
                    'status_changed',
                    $oldStatus,
                    ['value' => 'completed', 'progress_percentage' => 100],
                    'Completada automáticamente por cascada al completarse la actividad padre'
                );

                // Recursión para descendientes
                $this->cascadeCompletion($child);
            });
    }

    protected function recordHistory(
        Activity $activity,
        ?User    $user,
        string   $action,
        mixed    $oldValues = null,
        mixed    $newValues = null,
        ?string  $notes = null
    ): void {
        ActivityHistory::create([
            'activity_id' => $activity->id,
            'user_id'     => $user?->id ?? auth()->id() ?? $activity->created_by_id ?? 1,
            'action'      => $action,
            'old_values'  => $oldValues ?? [],
            'new_values'  => $newValues ?? [],
            'notes'       => $notes,
        ]);
    }

    protected function notifyGuests(Activity $activity): void
    {
        $metadata = $activity->metadata ?? [];
        $modified = false;

        // ── Firmantes EXTERNOS (guests) ──────────────────────────────────────
        if (!empty($metadata['guests'])) {
            $guests        = $metadata['guests'];
            $customMessage = $metadata['invitation_message'] ?? null;

            foreach ($guests as &$guest) {
                if (!empty($guest['notify']) && filter_var($guest['email'] ?? '', FILTER_VALIDATE_EMAIL)) {
                    try {
                        if ($activity->type === 'agreement') {
                            // Pre-generamos la URL con el host correcto ANTES de encolar el mail.
                            // El worker de cola no tiene contexto HTTP y usaría APP_URL (localhost en dev).
                            $signatureUrl = \Illuminate\Support\Facades\URL::temporarySignedRoute(
                                'agreements.signature.show',
                                now()->addDays(30),
                                [
                                    'team'     => $activity->team_id,
                                    'activity' => $activity->id,
                                    'email'    => $guest['email'],
                                ]
                            );
                            \Illuminate\Support\Facades\Mail::to($guest['email'])->send(
                                new \App\Mail\AgreementSignatureMail($activity, $guest['name'] ?? 'Firmante', auth()->user(), $customMessage, $guest['email'], $signatureUrl)
                            );
                        } else {
                            \Illuminate\Support\Facades\Mail::to($guest['email'])->send(
                                new \App\Mail\MeetingGuestInvitationMail($activity, $guest['name'] ?? 'Invitado', auth()->user(), $customMessage)
                            );
                        }
                    } catch (\Exception $e) {
                        \Illuminate\Support\Facades\Log::error("Failed to send guest invitation mail to {$guest['email']}: " . $e->getMessage());
                    }

                    $guest['notify'] = 0;
                    $modified = true;
                }
            }

            $metadata['guests'] = $guests;
        }

        // ── Firmantes INTERNOS (miembros asignados) — solo en agreement ──────
        if ($activity->type === 'agreement') {
            // Forzamos la recarga para ignorar caché y traemos también los grupos
            $activity->load(['assignedTo', 'assignedGroups.users']);

            $assignedUsers = $activity->assignedTo;
            foreach ($activity->assignedGroups as $group) {
                $assignedUsers = $assignedUsers->merge($group->users);
            }
            $assignedUsers = $assignedUsers->unique('id')->values();
            $assignedUserIdList = $assignedUsers->pluck('id')->map(fn($id) => (int) $id)->all();

            $selectionConfigured = !empty($metadata['signer_selection_configured']);
            $allowedSignerIds = $selectionConfigured
                ? array_values(array_intersect(
                    array_map('intval', is_array($metadata['signer_user_ids'] ?? null) ? $metadata['signer_user_ids'] : []),
                    $assignedUserIdList
                ))
                : $assignedUserIdList;

            $memberSignatures = $metadata['member_signatures'] ?? [];

            // Si se ha configurado explícitamente quién debe firmar, eliminar firmantes no firmados que ya no estén seleccionados
            if ($selectionConfigured) {
                $filteredSignatures = [];
                foreach ($memberSignatures as $sig) {
                    $uid = (int) ($sig['user_id'] ?? 0);
                    $alreadySigned = !empty($sig['signed_at']);
                    if ($alreadySigned || in_array($uid, $allowedSignerIds, true)) {
                        $filteredSignatures[] = $sig;
                    } else {
                        $modified = true;
                    }
                }
                $memberSignatures = $filteredSignatures;

                // Mantener signer_user_ids sincronizado (incluyendo siempre quienes ya firmaron)
                $signedIds = collect($memberSignatures)
                    ->filter(fn($s) => !empty($s['signed_at']))
                    ->pluck('user_id')
                    ->map(fn($id) => (int) $id)
                    ->all();
                $normalizedSignerIds = array_values(array_unique(array_merge($allowedSignerIds, $signedIds)));
                if (($metadata['signer_user_ids'] ?? null) !== $normalizedSignerIds) {
                    $metadata['signer_user_ids'] = $normalizedSignerIds;
                    $modified = true;
                }
            }

            $existingUserIds = collect($memberSignatures)->pluck('user_id')->map(fn($id) => (int) $id)->toArray();

            foreach ($assignedUsers as $user) {
                if (!in_array((int) $user->id, $allowedSignerIds, true)) {
                    // Usuario asignado solo para seguimiento / información, no firma
                    continue;
                }

                if (in_array((int) $user->id, $existingUserIds, true)) {
                    // Ya está registrado (puede tener ya su firma); no duplicar
                    continue;
                }

                // Añadir al registro de firmas internas
                $memberSignatures[] = [
                    'user_id'     => $user->id,
                    'name'        => $user->name,
                    'signed_at'   => null,
                    'notified_at' => now()->format('Y-m-d H:i:s'),
                ];

                // Notificación interna (push / email / telegram según preferencias del usuario)
                try {
                    $user->notify(new \App\Notifications\SignatureRequestedNotification($activity, auth()->user()));
                } catch (\Exception $e) {
                    \Illuminate\Support\Facades\Log::error("Failed to send SignatureRequestedNotification to user {$user->id}: " . $e->getMessage());
                }

                $modified = true;
            }

            if ($modified || !empty($memberSignatures)) {
                $metadata['member_signatures'] = array_values($memberSignatures);
            }
        }

        if ($modified) {
            $activity->updateQuietly(['metadata' => $metadata]);
        }
    }
}

