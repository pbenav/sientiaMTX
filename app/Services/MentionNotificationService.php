<?php

// SPDX-License-Identifier: AGPL-3.0-or-later
// Copyright (c) 2022-2026 pbenav <info@sientia.com>

namespace App\Services;

use App\Models\Activity;
use App\Models\Expediente;
use App\Models\Team;
use App\Models\User;
use App\Notifications\UserMentionedNotification;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;

/**
 * Servicio unificado para detectar y notificar menciones (<!--mention:ID-->)
 * en cualquier campo de texto editable de la aplicación.
 */
class MentionNotificationService
{
    /**
     * Extrae los IDs únicos de usuarios mencionados en una o varias cadenas de texto.
     *
     * @param  string|array|null  $content
     * @return array<int>
     */
    public function extractMentionedUserIds(string|array|null $content): array
    {
        if (empty($content)) {
            return [];
        }

        $texts = is_array($content) ? $this->flattenStrings($content) : [$content];
        $ids = [];

        foreach ($texts as $text) {
            if (!is_string($text) || !str_contains($text, '<!--mention:')) {
                continue;
            }

            if (preg_match_all('/<!--mention:(\d+)-->/', $text, $matches)) {
                foreach ($matches[1] as $id) {
                    $ids[(int) $id] = (int) $id;
                }
            }
        }

        return array_values($ids);
    }

    /**
     * Genera un extracto de texto limpio alrededor de la mención a un usuario concreto.
     */
    public function extractExcerpt(string|array|null $content, int $mentionedUserId, int $limit = 140): string
    {
        if (empty($content)) {
            return '';
        }

        $texts = is_array($content) ? $this->flattenStrings($content) : [$content];
        $marker = "<!--mention:{$mentionedUserId}-->";
        $targetText = null;

        foreach ($texts as $text) {
            if (is_string($text) && str_contains($text, $marker)) {
                $targetText = $text;
                break;
            }
        }

        if ($targetText === null) {
            $targetText = $texts[0] ?? '';
        }

        // Localizar el bloque/fragmento cercano a la mención si el texto es largo
        $pos = mb_strpos($targetText, $marker);
        if ($pos !== false && mb_strlen($targetText) > $limit + 60) {
            $start = max(0, $pos - 60);
            $snippet = mb_substr($targetText, $start, $limit + 120);
            if ($start > 0) {
                $snippet = '…' . ltrim($snippet);
            }
            $targetText = $snippet;
        }

        // Eliminar marcadores internos <!--mention:ID--> y ruido Markdown básico
        $clean = preg_replace('/<!--mention:\d+-->/', '', $targetText);
        $clean = preg_replace('/\*\*(@[^*]+)\*\*/', '$1', $clean);
        $clean = strip_tags($clean);
        $clean = preg_replace('/\s+/', ' ', trim($clean));

        return Str::limit($clean, $limit);
    }

    /**
     * Notifica únicamente a los usuarios recién mencionados (presentes en $newText y no en $oldText).
     *
     * @param  Team  $team
     * @param  User|null  $author
     * @param  string|array|null  $newText
     * @param  string|array|null  $oldText
     * @param  string  $contextLabel
     * @param  string  $resourceTitle
     * @param  string  $url
     * @param  array  $extraData
     * @param  callable|null  $canViewFilter  function(User $recipient): bool
     * @return int Cantidad de usuarios notificados
     */
    public function notifyNewMentions(
        Team $team,
        ?User $author,
        string|array|null $newText,
        string|array|null $oldText,
        string $contextLabel,
        string $resourceTitle,
        string $url,
        array $extraData = [],
        ?callable $canViewFilter = null
    ): int {
        if (!$author) {
            return 0;
        }

        $newIds = $this->extractMentionedUserIds($newText);
        if (empty($newIds)) {
            return 0;
        }

        $oldIds = $this->extractMentionedUserIds($oldText);
        $newlyMentionedIds = array_values(array_diff($newIds, $oldIds));

        // Nunca notificar al propio autor si se menciona a sí mismo
        $newlyMentionedIds = array_values(array_filter(
            $newlyMentionedIds,
            fn(int $id) => $id !== (int) $author->id
        ));

        if (empty($newlyMentionedIds)) {
            return 0;
        }

        // Solo notificar a miembros del equipo
        $recipients = $team->members()
            ->whereIn('users.id', $newlyMentionedIds)
            ->get()
            ->unique('id');

        if ($recipients->isEmpty()) {
            return 0;
        }

        $notifiedCount = 0;

        foreach ($recipients as $recipient) {
            if ($canViewFilter !== null && !$canViewFilter($recipient)) {
                continue;
            }

            try {
                $excerpt = $this->extractExcerpt($newText, (int) $recipient->id);

                $recipient->notify(new UserMentionedNotification(
                    author: $author,
                    team: $team,
                    contextLabel: $contextLabel,
                    resourceTitle: $resourceTitle,
                    excerpt: $excerpt,
                    url: $url,
                    extraData: $extraData
                ));

                $notifiedCount++;
            } catch (\Throwable $e) {
                Log::warning("No se pudo enviar notificación de mención al usuario #{$recipient->id}: {$e->getMessage()}");
            }
        }

        return $notifiedCount;
    }

    /**
     * Detecta y notifica menciones nuevas en todos los campos de texto de una Actividad
     * (descripción, observaciones, términos de acuerdo, mensaje de invitación y capítulos).
     */
    public function notifyActivityMentions(Activity $activity, ?array $oldValues = null, ?User $author = null): int
    {
        $author = $author ?? auth()->user();
        if (!$author) {
            return 0;
        }

        $activity->load(['team', 'assignments']);
        $team = $activity->team;
        if (!$team) {
            return 0;
        }

        $newMeta = is_array($activity->metadata) ? $activity->metadata : [];
        $oldMeta = is_array($oldValues['metadata'] ?? null) ? $oldValues['metadata'] : [];

        $fields = [
            [
                'label' => 'la descripción de la actividad',
                'new'   => $activity->description,
                'old'   => $oldValues['description'] ?? null,
            ],
            [
                'label' => 'las observaciones de la actividad',
                'new'   => $newMeta['observations'] ?? null,
                'old'   => $oldMeta['observations'] ?? null,
            ],
            [
                'label' => 'los términos del acuerdo',
                'new'   => $newMeta['terms'] ?? null,
                'old'   => $oldMeta['terms'] ?? null,
            ],
            [
                'label' => 'el mensaje de invitación',
                'new'   => $newMeta['invitation_message'] ?? null,
                'old'   => $oldMeta['invitation_message'] ?? null,
            ],
            [
                'label' => 'un capítulo del documento',
                'new'   => collect($newMeta['chapters'] ?? [])->pluck('content')->all(),
                'old'   => collect($oldMeta['chapters'] ?? [])->pluck('content')->all(),
            ],
        ];

        // Construir mapa usuario -> primer campo donde fue recién mencionado (evita duplicar notificaciones en un mismo guardado)
        $alreadyMentionedIds = $this->extractMentionedUserIds(array_map(fn($f) => $f['old'], $fields));
        $userContexts = [];

        foreach ($fields as $field) {
            $fieldNewIds = $this->extractMentionedUserIds($field['new']);
            foreach ($fieldNewIds as $uid) {
                if ($uid === (int) $author->id) {
                    continue;
                }
                if (in_array($uid, $alreadyMentionedIds, true)) {
                    continue;
                }
                if (!isset($userContexts[$uid])) {
                    $userContexts[$uid] = [
                        'label'   => $field['label'],
                        'content' => $field['new'],
                    ];
                }
            }
        }

        if (empty($userContexts)) {
            return 0;
        }

        $recipients = $team->members()
            ->whereIn('users.id', array_keys($userContexts))
            ->get()
            ->unique('id');

        $url = route('teams.activities.show', [$team, $activity]);
        $notified = 0;

        foreach ($recipients as $recipient) {
            // Respetar privacidad de la actividad
            if (!$recipient->can('view', $activity)) {
                continue;
            }

            $ctx = $userContexts[(int) $recipient->id] ?? null;
            if (!$ctx) {
                continue;
            }

            try {
                $excerpt = $this->extractExcerpt($ctx['content'], (int) $recipient->id);

                $recipient->notify(new UserMentionedNotification(
                    author: $author,
                    team: $team,
                    contextLabel: $ctx['label'],
                    resourceTitle: $activity->title,
                    excerpt: $excerpt,
                    url: $url,
                    extraData: [
                        'activity_id' => $activity->id,
                    ]
                ));

                $notified++;
            } catch (\Throwable $e) {
                Log::warning("No se pudo enviar notificación de mención en actividad #{$activity->id} al usuario #{$recipient->id}: {$e->getMessage()}");
            }
        }

        return $notified;
    }

    /**
     * Comprueba si un usuario puede visualizar un expediente dado su nivel de privacidad.
     */
    public function canViewExpediente(User $user, Team $team, Expediente $expediente): bool
    {
        if ($expediente->visibility !== 'private') {
            return true;
        }

        if ((int) $expediente->created_by_id === (int) $user->id) {
            return true;
        }

        if ((int) $expediente->assigned_user_id === (int) $user->id) {
            return true;
        }

        if ($user->isCoordinator($team)) {
            return true;
        }

        if ($expediente->assignments()->where('user_id', $user->id)->exists()) {
            return true;
        }

        return $expediente->assignments()
            ->whereHas('group.users', fn($q) => $q->where('users.id', $user->id))
            ->exists();
    }

    /**
     * Aplana recursivamente arrays de textos a una lista simple de strings.
     *
     * @param  array  $items
     * @return array<int, string>
     */
    private function flattenStrings(array $items): array
    {
        $result = [];
        array_walk_recursive($items, function ($value) use (&$result) {
            if (is_string($value) && $value !== '') {
                $result[] = $value;
            }
        });

        return $result;
    }
}
