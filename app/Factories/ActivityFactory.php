<?php

// SPDX-License-Identifier: AGPL-3.0-or-later
// Copyright (c) 2022-2026 pbenav <info@sientia.com>

namespace App\Factories;

use App\Models\Team;
use App\Models\Activity;
use App\Models\ActivityAttachment;
use App\Models\Activities\AllowanceActivity;
use App\Models\Skill;
use App\Models\UserAllowanceSetting;
use App\Contracts\ExportableActivityInterface;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

/**
 * Factoría universal para la importación y exportación de Actividades.
 * Orquesta la creación dinámica de subtipos basándose en el esquema v2,
 * manteniendo soporte legacy para v1.
 */
class ActivityFactory
{
    /**
     * Crea una actividad polimórfica a partir de un contenido JSON.
     *
     * @param Team $team
     * @param string $jsonContent
     * @return Activity
     * @throws \Exception
     */
    public function makeFromJson(Team $team, string $jsonContent): Activity
    {
        $data = json_decode($jsonContent, true);

        if (json_last_error() !== JSON_ERROR_NONE) {
            Log::warning('ActivityFactory: JSON decodificación fallida - ' . json_last_error_msg());
            throw new \InvalidArgumentException(__('Formato de datos JSON inválido.'));
        }

        // ─── 1. Capa de Adaptación Legacy (v1 -> v2) ──────────────────────────
        $version = $data['version'] ?? $data['type'] ?? 'unknown';

        $privateNotes = [];
        $attachmentsData = [];

        if ($version === 'sientia_task_v1') {
            $taskData = $data['task'] ?? [];
            $core = [
                'type'                 => $taskData['type'] ?? 'task',
                'title'                => $taskData['title'] ?? __('Sin título'),
                'description'          => $taskData['description'] ?? null,
                'priority'             => $taskData['priority'] ?? 'medium',
                'urgency'              => $taskData['urgency'] ?? 'medium',
                'visibility'           => $taskData['visibility'] ?? 'private',
                'is_template'          => $taskData['is_template'] ?? false,
                'skills'               => $taskData['skills'] ?? [],
                'tags'                 => $taskData['tags'] ?? [],
            ];
            // En v1, las specs estaban dispersas en la raíz
            $specs = [
                'cognitive_load'       => $taskData['cognitive_load'] ?? 1,
                'is_backstage'         => $taskData['is_backstage'] ?? false,
                'autoprogram_settings' => $taskData['autoprogram_settings'] ?? null,
                'is_out_of_skill_tree' => $taskData['is_out_of_skill_tree'] ?? false,
            ];
        } elseif ($version === 'sientia_activity_v2') {
            $core = $data['core'] ?? [];
            $specs = $data['specs'] ?? [];
            $privateNotes = is_array($data['private_notes'] ?? null) ? $data['private_notes'] : [];
            $attachmentsData = is_array($data['attachments'] ?? null) ? $data['attachments'] : [];
        } else {
            Log::warning('ActivityFactory: Versión de esquema no soportada: ' . $version);
            throw new \InvalidArgumentException(__('Versión de esquema JSON no soportada.'));
        }

        // Validación estricta del $core (Seguridad)
        $coreValidator = \Illuminate\Support\Facades\Validator::make($core, [
            'type'           => 'required|string|max:50',
            'title'          => 'required|string|max:255',
            'description'    => 'nullable|string|max:1000000',
            'priority'       => 'nullable|string|in:low,medium,high,critical',
            'urgency'        => 'nullable|string|in:low,medium,high,critical',
            'visibility'     => 'nullable|string|in:public,private,semi-private,semiprivate,team',
            'is_template'    => 'nullable|boolean',
            'status'         => 'nullable|array',
            'due_date'       => 'nullable|date',
            'scheduled_date' => 'nullable|date',
            'skills'         => 'nullable|array',
            'tags'           => 'nullable|array',
        ]);

        if ($coreValidator->fails()) {
            throw new \InvalidArgumentException('Datos principales (core) inválidos: ' . implode(', ', $coreValidator->errors()->all()));
        }

        $type = $core['type'] ?? 'task';

        if ($type === 'allowance' && auth()->user() && !auth()->user()->hasAllowancesEnabledForTeam($team->id)) {
            throw new \InvalidArgumentException('El módulo de Dietas y Desplazamientos no está habilitado para tu cuenta en este equipo.');
        }

        // ─── 2. Transacción de Creación y Asignación de Specs ────────────────
        return DB::transaction(function () use ($team, $core, $specs, $privateNotes, $attachmentsData, $type, $version) {
            $user = auth()->user();
            $userId = $user ? $user->id : null;

            // Instanciar el modelo concreto o base
            $modelClass = Activity::SUBTYPES[$type] ?? Activity::class;
            
            /** @var Activity $activity */
            $activity = new $modelClass();
            $activity->team_id = $team->id;
            $activity->created_by_id = $userId;
            $activity->type = $type;
            $activity->title = $core['title'];
            $activity->description = $core['description'] ?? null;
            $activity->priority = $core['priority'] ?? 'medium';
            $activity->visibility = $core['visibility'] ?? 'private';
            $activity->is_template = $core['is_template'] ?? false;
            $activity->status = $core['status'] ?? ['value' => 'pending', 'label' => 'Pendiente'];
            $activity->due_date = !empty($core['due_date']) ? \Carbon\Carbon::parse($core['due_date']) : null;
            $activity->scheduled_date = !empty($core['scheduled_date']) ? \Carbon\Carbon::parse($core['scheduled_date']) : null;
            $activity->original_due_date = $activity->due_date;
            $activity->progress_percentage = 0;
            $activity->kanban_order = 0;

            // Asignar Urgencia al metadata base
            $activity->urgency = $core['urgency'] ?? 'medium';

            // Inyectar Specs si el subtipo soporta el contrato
            if ($activity instanceof ExportableActivityInterface) {
                $activity->importSpecs($specs);
            } else {
                // Fallback genérico para tipos personalizados sin contrato estricto
                $meta = $activity->metadata ?? [];
                
                // Filtro de seguridad (Mass Assignment) usando TemplateLoader
                $loader = app(\App\Services\TemplateLoader::class);
                $template = $loader->getTemplate($activity->type);
                if ($template && isset($template['properties'])) {
                    $allowedKeys = array_keys($template['properties']);
                    // Siempre permitimos capítulos si es un documento (u otras propiedades reservadas)
                    if ($activity->type === 'document') {
                        $allowedKeys[] = 'chapters';
                    }
                    $specs = array_intersect_key($specs, array_flip($allowedKeys));
                }
                
                $activity->metadata = array_merge($meta, $specs);
            }
            if ($type === 'allowance') {
                $defaults = UserAllowanceSetting::forUser($user);
                $metaNormalized = AllowanceActivity::normalizeMetadataTotals($activity->metadata ?? [], $defaults);
                $activity->metadata = $metaNormalized;

                $resolvedDates = AllowanceActivity::resolveScheduleDates($metaNormalized);
                if ($resolvedDates['scheduled_date']) {
                    $activity->scheduled_date = $resolvedDates['scheduled_date'];
                }
                if ($resolvedDates['due_date']) {
                    $activity->due_date = $resolvedDates['due_date'];
                    $activity->original_due_date = $resolvedDates['due_date'];
                }

                $stVal = is_array($activity->status) ? ($activity->status['value'] ?? 'pending') : (string) $activity->status;
                $activity->progress_percentage = match ($stVal) {
                    'paid', 'cancelled' => 100,
                    'submitted'         => 50,
                    default             => 0,
                };
            }

            if (empty($activity->uuid)) {
                $activity->uuid = Str::uuid()->toString();
            }
            $activity->save();

            // ─── 3. Sincronización de Especialidades (Skills) ─────────────────
            if (!empty($core['skills']) && is_array($core['skills'])) {
                $skillNames = array_column($core['skills'], 'name');
                $skillIds = Skill::forTeam($team->id)
                    ->whereIn('name', $skillNames)
                    ->pluck('id');
                $activity->skills()->sync($skillIds);
            }

            // ─── 4. Sincronización de Etiquetas (Tags) ────────────────────────
            if (!empty($core['tags']) && is_array($core['tags'])) {
                foreach ($core['tags'] as $tagData) {
                    if (!empty($tagData['tag'])) {
                        $activity->tags()->create([
                            'tag'       => $tagData['tag'],
                            'color_hex' => $tagData['color_hex'] ?? '#6366f1',
                        ]);
                    }
                }
            }

            // ─── 5. Importación de Notas Privadas (si vienen en el JSON) ─────
            $importedPrivateNotesCount = 0;
            if ($userId && !empty($privateNotes)) {
                foreach (array_slice($privateNotes, 0, 50) as $noteItem) {
                    $content = is_array($noteItem) ? ($noteItem['content'] ?? null) : (is_string($noteItem) ? $noteItem : null);
                    if (is_string($content) && trim($content) !== '') {
                        $activity->notes()->create([
                            'user_id'    => $userId,
                            'content'    => mb_substr($content, 0, 100000),
                            'visibility' => 'private',
                        ]);
                        $importedPrivateNotesCount++;
                    }
                }
            }

            // ─── 5b. Importación de Adjuntos, Tickets y Documentos Acreditativos ─
            $importedAttachmentsCount = 0;
            if (!empty($attachmentsData)) {
                foreach (array_slice($attachmentsData, 0, 50) as $attItem) {
                    if (!is_array($attItem) || empty($attItem['file_name'])) {
                        continue;
                    }
                    $cat = in_array($attItem['category'] ?? 'attachment', ['receipt', 'accreditation', 'attachment'], true)
                        ? $attItem['category']
                        : 'attachment';

                    if (($attItem['disk'] ?? 'local') === 'google_drive' && !empty($attItem['google_drive_url'])) {
                        ActivityAttachment::create([
                            'uuid'           => Str::uuid()->toString(),
                            'activity_id'    => $activity->id,
                            'uploaded_by_id' => $userId,
                            'file_name'      => mb_substr((string) $attItem['file_name'], 0, 255),
                            'file_path'      => (string) $attItem['google_drive_url'],
                            'disk'           => 'google_drive',
                            'mime_type'      => $attItem['mime_type'] ?? 'application/octet-stream',
                            'file_size'      => (int) ($attItem['file_size'] ?? 0),
                            'label'          => !empty($attItem['label']) ? mb_substr((string) $attItem['label'], 0, 255) : null,
                            'category'       => $cat,
                            'receipt_type'   => in_array($cat, ['receipt', 'accreditation'], true) ? ($attItem['receipt_type'] ?? null) : null,
                            'amount'         => $cat === 'receipt' && isset($attItem['amount']) && $attItem['amount'] !== '' ? (float) $attItem['amount'] : null,
                        ]);
                        $importedAttachmentsCount++;
                        continue;
                    }

                    if (!empty($attItem['content_base64']) && is_string($attItem['content_base64'])) {
                        $binary = base64_decode($attItem['content_base64'], true);
                        if ($binary === false || strlen($binary) === 0 || strlen($binary) > 12 * 1024 * 1024) {
                            continue;
                        }
                        if (method_exists($team, 'hasAvailableQuota') && !$team->hasAvailableQuota(strlen($binary))) {
                            continue;
                        }

                        $ext = preg_replace('/[^a-zA-Z0-9]/', '', pathinfo((string) $attItem['file_name'], PATHINFO_EXTENSION));
                        $storedName = Str::uuid()->toString() . ($ext ? '.' . $ext : '');
                        $storedPath = "activities/{$activity->id}/{$storedName}";
                        Storage::disk('local')->put($storedPath, $binary);

                        ActivityAttachment::create([
                            'uuid'           => Str::uuid()->toString(),
                            'activity_id'    => $activity->id,
                            'uploaded_by_id' => $userId,
                            'file_name'      => mb_substr((string) $attItem['file_name'], 0, 255),
                            'file_path'      => $storedPath,
                            'disk'           => 'local',
                            'mime_type'      => $attItem['mime_type'] ?? 'application/octet-stream',
                            'file_size'      => strlen($binary),
                            'label'          => !empty($attItem['label']) ? mb_substr((string) $attItem['label'], 0, 255) : null,
                            'category'       => $cat,
                            'receipt_type'   => in_array($cat, ['receipt', 'accreditation'], true) ? ($attItem['receipt_type'] ?? null) : null,
                            'amount'         => $cat === 'receipt' && isset($attItem['amount']) && $attItem['amount'] !== '' ? (float) $attItem['amount'] : null,
                            'sha256'         => hash('sha256', $binary),
                        ]);
                        $importedAttachmentsCount++;
                    }
                }
            }

            // ─── 6. Sincronización Kanban y Matrix ────────────────────────────
            if (method_exists($activity, 'syncKanbanColumn')) {
                $activity->syncKanbanColumn();
            }

            // ─── 7. Registro de Historial de Auditoría ────────────────────────
            if ($userId) {
                $historyNote = "Importado mediante esquema JSON ({$version})";
                if ($importedPrivateNotesCount > 0) {
                    $historyNote .= " con {$importedPrivateNotesCount} nota(s) privada(s)";
                }
                if ($importedAttachmentsCount > 0) {
                    $historyNote .= " y {$importedAttachmentsCount} archivo(s)/justificante(s)";
                }
                $activity->histories()->create([
                    'user_id' => $userId,
                    'action'  => 'imported',
                    'notes'   => $historyNote
                ]);
            }

            if ($type === 'allowance' && class_exists(\App\Jobs\SyncAllowanceWithCth::class)) {
                \App\Jobs\SyncAllowanceWithCth::dispatch($activity->id);
            }

            return $activity;
        });
    }

    /**
     * Exporta una actividad a la estructura de array compatible con JSON v2.
     *
     * Por privacidad por defecto, las notas privadas NO se incluyen salvo que
     * $includePrivateNotes sea explícitamente true, en cuyo caso se exportan
     * ÚNICAMENTE las notas privadas pertenecientes al usuario indicado (o autenticado).
     *
     * @param Activity $activity
     * @param bool $includePrivateNotes
     * @param int|null $forUserId
     * @return array
     */
    public function exportToJson(Activity $activity, bool $includePrivateNotes = false, ?int $forUserId = null, bool $includeAttachments = true): array
    {
        $subtype = $activity->asSubtype();
        $scheduledDate = $subtype->scheduled_date;
        $dueDate = $subtype->due_date;

        // Para Dietas, garantizar que las fechas core reflejan la fecha real del viaje (travel_date / travel_end_date)
        if (($subtype->type ?? null) === 'allowance') {
            $resolvedDates = AllowanceActivity::resolveScheduleDates($subtype->metadata ?? []);
            if ($resolvedDates['scheduled_date']) {
                $scheduledDate = $resolvedDates['scheduled_date'];
            }
            if ($resolvedDates['due_date']) {
                $dueDate = $resolvedDates['due_date'];
            }
        }

        $core = [
            'type'           => $subtype->type ?? 'task',
            'title'          => $subtype->title,
            'description'    => $subtype->description,
            'priority'       => $subtype->priority,
            'urgency'        => $subtype->urgency,
            'visibility'     => $subtype->visibility,
            'is_template'    => $subtype->is_template,
            'status'         => $subtype->status,
            'due_date'       => $dueDate ? $dueDate->toIso8601String() : null,
            'scheduled_date' => $scheduledDate ? $scheduledDate->toIso8601String() : null,
            'skills'         => $subtype->skills->map(fn($s) => ['name' => $s->name, 'category' => $s->category])->toArray(),
            'tags'           => $subtype->tags->map(fn($t) => ['tag' => $t->tag, 'color_hex' => $t->color_hex])->toArray(),
        ];

        $specs = [];
        if ($subtype instanceof ExportableActivityInterface) {
            $specs = $subtype->exportSpecs();
        } else {
            // Cosecha genérica de metadatos excluyendo los propios del core
            $meta = $subtype->metadata ?? [];
            unset($meta['urgency']);
            $specs = $meta;
        }

        $payload = [
            '$schema'     => 'https://sientia.com/schemas/activity-v2.json',
            'version'     => 'sientia_activity_v2',
            'exported_at' => now()->toIso8601String(),
            'core'        => $core,
            'specs'       => $specs,
        ];

        // Exportar adjuntos, tickets y documentos acreditativos (empaquetados en base64 si son locales)
        if ($includeAttachments) {
            $activity->loadMissing('attachments');
            $exportedAttachments = [];
            $totalBinaryBytes = 0;
            $maxFileBytes = 10 * 1024 * 1024;  // 10 MB por archivo
            $maxTotalBytes = 20 * 1024 * 1024; // 20 MB totales en JSON

            foreach ($activity->attachments as $att) {
                $entry = [
                    'uuid'         => $att->uuid,
                    'file_name'    => $att->file_name,
                    'mime_type'    => $att->mime_type,
                    'file_size'    => (int) ($att->file_size ?? 0),
                    'label'        => $att->label,
                    'category'     => $att->category ?: 'attachment',
                    'receipt_type' => $att->receipt_type,
                    'amount'       => $att->amount !== null ? (float) $att->amount : null,
                    'sha256'       => $att->sha256,
                    'disk'         => $att->disk,
                ];

                if ($att->disk === 'google_drive') {
                    $entry['google_drive_url'] = $att->file_path;
                    $exportedAttachments[] = $entry;
                    continue;
                }

                if ($att->file_path && Storage::disk($att->disk)->exists($att->file_path)) {
                    $size = (int) Storage::disk($att->disk)->size($att->file_path);
                    if ($size > 0 && $size <= $maxFileBytes && ($totalBinaryBytes + $size) <= $maxTotalBytes) {
                        $raw = Storage::disk($att->disk)->get($att->file_path);
                        $entry['content_base64'] = base64_encode($raw);
                        $entry['sha256'] = $entry['sha256'] ?: hash('sha256', $raw);
                        $totalBinaryBytes += $size;
                    } else {
                        $entry['omitted_reason'] = 'size_limit_exceeded';
                    }
                    $exportedAttachments[] = $entry;
                }
            }

            if (!empty($exportedAttachments)) {
                $payload['attachments'] = $exportedAttachments;
            }
        }

        if ($includePrivateNotes) {
            $ownerId = $forUserId ?? auth()->id();
            if ($ownerId) {
                $userPrivateNotes = $activity->notes()
                    ->where('visibility', 'private')
                    ->where('user_id', $ownerId)
                    ->orderBy('created_at')
                    ->get()
                    ->filter(fn($n) => is_string($n->content) && trim($n->content) !== '')
                    ->map(fn($n) => [
                        'content'    => $n->content,
                        'created_at' => $n->created_at ? $n->created_at->toIso8601String() : null,
                    ])
                    ->values()
                    ->toArray();

                if (!empty($userPrivateNotes)) {
                    $payload['private_notes'] = $userPrivateNotes;
                }
            }
        }

        return $payload;
    }
}
