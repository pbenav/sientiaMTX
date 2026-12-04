<?php

// SPDX-License-Identifier: AGPL-3.0-or-later
// Copyright (c) 2022-2026 pbenav <info@sientia.com>

namespace App\Traits;

use App\Models\Team;
use App\Models\User;

/**
 * Fuente única de verdad para el catálogo de tipos de actividad creables en un equipo.
 * Utilizado tanto por el componente reutilizable <x-teams.new-activity-button>
 * como por el selector visual de tipos (select_type), evitando duplicación de código.
 */
trait ProvidesActivityCreationMenu
{
    /**
     * Devuelve los tipos de actividad disponibles para el usuario en el equipo indicado,
     * aplicando permisos granulares (p. ej. Dietas y Desplazamientos).
     *
     * @param  Team        $team
     * @param  User|null   $user
     * @param  array       $extraParams  Parámetros extra de query (p. ej. ['expediente_id' => 12])
     * @return array<int, array<string, mixed>>
     */
    public function buildActivityCreationTypes(Team $team, ?User $user = null, array $extraParams = []): array
    {
        $user = $user ?? auth()->user();
        $cleanExtra = array_filter($extraParams, fn($v) => $v !== null && $v !== '');

        $makeUrl = fn(string $type) => route('teams.activities.create', array_merge(
            ['team' => $team, 'type' => $type],
            $cleanExtra
        ));

        $types = [
            [
                'type'              => 'task',
                'label'             => __('activities.types.task'),
                'short_description' => __('teams.plan_new_assignable_task'),
                'long_description'  => __('Create a standard task to assign work, track progress, add subtasks, and collaborate in real-time.'),
                'emoji'             => '📋',
                'badge_classes'     => 'bg-blue-100 dark:bg-blue-900/40 text-blue-600 dark:text-blue-400',
                'hover_classes'     => 'hover:bg-gray-50 dark:hover:bg-white/5',
                'card_circle'       => 'bg-blue-500/10 dark:bg-blue-500/5',
                'card_icon'         => 'bg-blue-500/10 dark:bg-blue-500/20 text-blue-600 dark:text-blue-400',
                'svg_path'          => 'M9 5H7a2 2 0 00-2 2v12a2 2 0 002 2h10a2 2 0 002-2V7a2 2 0 00-2-2h-2M9 5a2 2 0 002 2h2a2 2 0 002-2M9 5a2 2 0 012-2h2a2 2 0 012 2',
                'url'               => $makeUrl('task'),
            ],
            [
                'type'              => 'document',
                'label'             => __('activities.types.document'),
                'short_description' => 'Informes, actas y documentos colaborativos',
                'long_description'  => __('Draft reports, minutes, proposals or collaborative documents directly with the integrated OnlyOffice editor.'),
                'emoji'             => '📄',
                'badge_classes'     => 'bg-emerald-100 dark:bg-emerald-900/40 text-emerald-600 dark:text-emerald-400',
                'hover_classes'     => 'hover:bg-gray-50 dark:hover:bg-white/5',
                'card_circle'       => 'bg-emerald-500/10 dark:bg-emerald-500/5',
                'card_icon'         => 'bg-emerald-500/10 dark:bg-emerald-500/20 text-emerald-600 dark:text-emerald-400',
                'svg_path'          => 'M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z',
                'url'               => $makeUrl('document'),
            ],
            [
                'type'              => 'meeting',
                'label'             => __('activities.types.meeting'),
                'short_description' => 'Reuniones presenciales o videoconferencia',
                'long_description'  => __('Schedule virtual or in-person meetings, generate video rooms, and attach agendas or minutes.'),
                'emoji'             => '🎥',
                'badge_classes'     => 'bg-pink-100 dark:bg-pink-900/40 text-pink-600 dark:text-pink-400',
                'hover_classes'     => 'hover:bg-gray-50 dark:hover:bg-white/5',
                'card_circle'       => 'bg-pink-500/10 dark:bg-pink-500/5',
                'card_icon'         => 'bg-pink-500/10 dark:bg-pink-500/20 text-pink-600 dark:text-pink-400',
                'svg_path'          => 'M15 10l4.553-2.276A1 1 0 0121 8.618v6.764a1 1 0 01-1.447.894L15 14M5 18h8a2 2 0 002-2V8a2 2 0 00-2-2H5a2 2 0 00-2 2v8a2 2 0 002 2z',
                'url'               => $makeUrl('meeting'),
            ],
            [
                'type'              => 'note',
                'label'             => __('activities.types.note'),
                'short_description' => 'Ideas, notas y apuntes de equipo',
                'long_description'  => __('Save ideas, notes, remarks or relevant details to keep them available for team members.'),
                'emoji'             => '📝',
                'badge_classes'     => 'bg-amber-100 dark:bg-amber-900/40 text-amber-600 dark:text-amber-400',
                'hover_classes'     => 'hover:bg-gray-50 dark:hover:bg-white/5',
                'card_circle'       => 'bg-amber-500/10 dark:bg-amber-500/5',
                'card_icon'         => 'bg-amber-500/10 dark:bg-amber-500/20 text-amber-600 dark:text-amber-400',
                'svg_path'          => 'M11 5H6a2 2 0 00-2 2v11a2 2 0 002 2h11a2 2 0 002-2v-5m-1.414-9.414a2 2 0 112.828 2.828L11.828 15H9v-2.828l8.586-8.586z',
                'url'               => $makeUrl('note'),
            ],
            [
                'type'              => 'agreement',
                'label'             => __('activities.types.agreement'),
                'short_description' => 'Acuerdos, decisiones e hitos del equipo',
                'long_description'  => __('Record consensus decisions, agreement minutes, or key team milestones to maintain a clear historical record.'),
                'emoji'             => '✅',
                'badge_classes'     => 'bg-purple-100 dark:bg-purple-900/40 text-purple-600 dark:text-purple-400',
                'hover_classes'     => 'hover:bg-gray-50 dark:hover:bg-white/5',
                'card_circle'       => 'bg-purple-500/10 dark:bg-purple-500/5',
                'card_icon'         => 'bg-purple-500/10 dark:bg-purple-500/20 text-purple-600 dark:text-purple-400',
                'svg_path'          => 'M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z',
                'url'               => $makeUrl('agreement'),
            ],
            [
                'type'              => 'link',
                'label'             => __('activities.types.link'),
                'short_description' => 'URLs y recursos externos importantes',
                'long_description'  => __('Store URLs or external resources such as dashboards, repositories, or spreadsheets important to the team.'),
                'emoji'             => '🔗',
                'badge_classes'     => 'bg-orange-100 dark:bg-orange-900/40 text-orange-600 dark:text-orange-400',
                'hover_classes'     => 'hover:bg-gray-50 dark:hover:bg-white/5',
                'card_circle'       => 'bg-orange-500/10 dark:bg-orange-500/5',
                'card_icon'         => 'bg-orange-500/10 dark:bg-orange-500/20 text-orange-600 dark:text-orange-400',
                'svg_path'          => 'M13.828 10.172a4 4 0 00-5.656 0l-4 4a4 4 0 105.656 5.656l1.102-1.101m-.758-4.899a4 4 0 005.656 0l4-4a4 4 0 00-5.656-5.656l-1.1 1.1',
                'url'               => $makeUrl('link'),
            ],
            [
                'type'              => 'reminder',
                'label'             => __('activities.types.reminder'),
                'short_description' => 'Avisos y recordatorios programados',
                'long_description'  => __('Set up automatic reminders with timely alerts for team members about important dates or events.'),
                'emoji'             => '🔔',
                'badge_classes'     => 'bg-cyan-100 dark:bg-cyan-900/40 text-cyan-600 dark:text-cyan-400',
                'hover_classes'     => 'hover:bg-gray-50 dark:hover:bg-white/5',
                'card_circle'       => 'bg-cyan-500/10 dark:bg-cyan-500/5',
                'card_icon'         => 'bg-cyan-500/10 dark:bg-cyan-500/20 text-cyan-600 dark:text-cyan-400',
                'svg_path'          => 'M15 17h5l-1.405-1.405A2.032 2.032 0 0118 14.158V11a6.002 6.002 0 00-4-5.659V5a2 2 0 10-4 0v.341C7.67 6.165 6 8.388 6 11v3.159c0 .538-.214 1.055-.595 1.436L4 17h5m6 0v1a3 3 0 11-6 0v-1m6 0H9',
                'url'               => $makeUrl('reminder'),
            ],
        ];

        if ($user && method_exists($user, 'hasAllowancesEnabledForTeam') && $user->hasAllowancesEnabledForTeam($team->id)) {
            $types[] = [
                'type'              => 'allowance',
                'label'             => __('activities.types.allowance'),
                'short_description' => 'Viajes, congresos, tickets, km e informes',
                'long_description'  => __('Gestiona dietas por viajes, congresos y desplazamientos, sube tickets y justificantes diferenciados, genera el PDF oficial y controla su estado (pendiente, presentada, cobrada).'),
                'emoji'             => '💼',
                'badge_classes'     => 'bg-teal-100 dark:bg-teal-900/40 text-teal-600 dark:text-teal-400',
                'hover_classes'     => 'hover:bg-teal-50/70 dark:hover:bg-teal-950/30',
                'card_circle'       => 'bg-teal-500/10 dark:bg-teal-500/5',
                'card_icon'         => 'bg-teal-500/10 dark:bg-teal-500/20 text-teal-600 dark:text-teal-400',
                'svg_path'          => null,
                'url'               => $makeUrl('allowance'),
            ];
        }

        return $types;
    }

    /**
     * Comprueba si el usuario puede ver las acciones de importación (archivo / JSON).
     */
    public function canImportActivities(Team $team, ?User $user = null): bool
    {
        $user = $user ?? auth()->user();
        if (!$user) {
            return false;
        }
        return (bool) ($user->is_admin || $team->isCoordinator($user));
    }
}
