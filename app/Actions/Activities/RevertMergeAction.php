<?php

// SPDX-License-Identifier: AGPL-3.0-or-later
// Copyright (c) 2022-2026 pbenav <info@sientia.com>

namespace App\Actions\Activities;

use App\Models\Activity;
use App\Models\ActivityAssignment;
use App\Models\ActivityAttachment;
use App\Models\ActivityHistory;
use App\Models\ActivityMerge;
use App\Models\ActivityNote;
use App\Models\ActivityTag;
use App\Models\Kudo;
use App\Models\TimeLog;
use App\Models\User;
use Illuminate\Support\Facades\DB;

/**
 * Revierte una fusión de actividades de forma precisa y no destructiva,
 * restaurando la actividad origen y devolviendo únicamente los elementos
 * que pertenecían a ella según el snapshot de la fusión.
 */
class RevertMergeAction
{
    /**
     * @return array{success: bool, message: string, source_activity: ?Activity}
     */
    public function execute(ActivityMerge $merge, User $actor): array
    {
        if ($merge->isReverted()) {
            return [
                'success'         => false,
                'message'         => 'Esta fusión ya ha sido revertida anteriormente.',
                'source_activity' => null,
            ];
        }

        $target = Activity::find($merge->target_activity_id);
        if (!$target) {
            return [
                'success'         => false,
                'message'         => 'No se encontró la actividad de destino.',
                'source_activity' => null,
            ];
        }

        $source = Activity::withTrashed()->find($merge->source_activity_id);
        if (!$source) {
            return [
                'success'         => false,
                'message'         => 'La actividad original fue eliminada permanentemente de la papelera y ya no se puede restaurar.',
                'source_activity' => null,
            ];
        }

        $snapshot = $merge->snapshot ?? [];

        DB::transaction(function () use ($merge, $target, $source, $snapshot, $actor) {
            // 1. Restaurar la actividad origen si estaba en papelera
            if ($source->trashed()) {
                $source->restore();
            }

            // 2. Devolver relaciones exactas registradas en el snapshot
            if (!empty($snapshot['children_ids'])) {
                Activity::withTrashed()
                    ->whereIn('id', $snapshot['children_ids'])
                    ->where('parent_id', $target->id)
                    ->update(['parent_id' => $source->id]);
            }

            if (!empty($snapshot['time_log_ids'])) {
                TimeLog::whereIn('id', $snapshot['time_log_ids'])
                    ->where('task_id', $target->id)
                    ->update(['task_id' => $source->id]);
            }

            if (!empty($snapshot['attachment_ids'])) {
                ActivityAttachment::whereIn('id', $snapshot['attachment_ids'])
                    ->where('activity_id', $target->id)
                    ->update(['activity_id' => $source->id]);
            }

            if (!empty($snapshot['note_ids'])) {
                ActivityNote::whereIn('id', $snapshot['note_ids'])
                    ->where('activity_id', $target->id)
                    ->update(['activity_id' => $source->id]);
            }

            if (!empty($snapshot['kudo_ids'])) {
                Kudo::whereIn('id', $snapshot['kudo_ids'])
                    ->where('task_id', $target->id)
                    ->update(['task_id' => $source->id]);
            }

            if (!empty($snapshot['history_ids'])) {
                ActivityHistory::whereIn('id', $snapshot['history_ids'])
                    ->where('activity_id', $target->id)
                    ->update(['activity_id' => $source->id]);
            }

            if (!empty($snapshot['tag_ids'])) {
                ActivityTag::whereIn('id', $snapshot['tag_ids'])
                    ->where('activity_id', $target->id)
                    ->update(['activity_id' => $source->id]);
            }

            if (!empty($snapshot['assignment_ids'])) {
                ActivityAssignment::whereIn('id', $snapshot['assignment_ids'])
                    ->where('activity_id', $target->id)
                    ->update(['activity_id' => $source->id]);
            }

            // 3. Retirar de target los enlaces incorporados por esta fusión
            $metadata = is_array($target->metadata) ? $target->metadata : [];
            $metadataChanged = false;

            if (!empty($snapshot['added_link_urls']) && !empty($metadata['links']) && is_array($metadata['links'])) {
                $urlsToRemove = array_fill_keys(
                    array_map(fn($u) => rtrim(trim((string) $u), '/'), $snapshot['added_link_urls']),
                    true
                );

                $filteredLinks = array_values(array_filter(
                    $metadata['links'],
                    fn($item) => !is_array($item) || !isset($urlsToRemove[rtrim(trim((string) ($item['url'] ?? '')), '/')])
                ));

                $metadata['links'] = $filteredLinks;
                if (array_key_exists('url', $metadata)) {
                    $metadata['url'] = $filteredLinks[0]['url'] ?? null;
                }
                $metadataChanged = true;
            }

            // 4. Retirar el bloque concatenado en description (sin tocar ediciones posteriores)
            if (!empty($snapshot['appended_description_block']) && is_string($target->description)) {
                $block = $snapshot['appended_description_block'];
                if (str_contains($target->description, $block)) {
                    $target->description = trim(str_replace($block, '', $target->description));
                }
            }

            // 5. Retirar el bloque concatenado en metadata['observations']
            if (!empty($snapshot['appended_observations_block']) && is_string($metadata['observations'] ?? null)) {
                $obsBlock = $snapshot['appended_observations_block'];
                if (str_contains($metadata['observations'], $obsBlock)) {
                    $metadata['observations'] = trim(str_replace($obsBlock, '', $metadata['observations']));
                    $metadataChanged = true;
                }
            }

            if ($metadataChanged) {
                $target->metadata = $metadata;
            }

            $target->save();

            // 6. Marcar la fusión como revertida
            $merge->update([
                'reverted_at'    => now(),
                'reverted_by_id' => $actor->id,
            ]);

            // 7. Registrar historial en ambas actividades
            $target->histories()->create([
                'user_id' => $actor->id,
                'action'  => 'merge_reverted',
                'notes'   => "Fusión revertida: la actividad ID #{$source->id} ('{$source->title}') ha sido restaurada y sus elementos devueltos.",
            ]);

            $source->histories()->create([
                'user_id' => $actor->id,
                'action'  => 'merge_reverted',
                'notes'   => "Actividad restaurada al revertir la fusión con ID #{$target->id} ('{$target->title}').",
            ]);
        });

        return [
            'success'         => true,
            'message'         => "Fusión revertida correctamente: «{$source->title}» ha sido restaurada con todos sus elementos.",
            'source_activity' => $source->fresh(),
        ];
    }
}
