<?php

// SPDX-License-Identifier: AGPL-3.0-or-later
// Copyright (c) 2022-2026 pbenav <info@sientia.com>

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Registro estructurado de una fusión entre actividades, con soporte para reversión segura.
 */
class ActivityMerge extends Model
{
    protected $fillable = [
        'team_id',
        'target_activity_id',
        'source_activity_id',
        'source_title',
        'source_type',
        'merged_by_id',
        'snapshot',
        'reverted_at',
        'reverted_by_id',
    ];

    protected $casts = [
        'snapshot'    => 'array',
        'reverted_at' => 'datetime',
    ];

    public function team(): BelongsTo
    {
        return $this->belongsTo(Team::class);
    }

    public function targetActivity(): BelongsTo
    {
        return $this->belongsTo(Activity::class, 'target_activity_id')->withTrashed();
    }

    public function sourceActivity(): BelongsTo
    {
        return $this->belongsTo(Activity::class, 'source_activity_id')->withTrashed();
    }

    public function mergedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'merged_by_id');
    }

    public function revertedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'reverted_by_id');
    }

    public function isReverted(): bool
    {
        return $this->reverted_at !== null;
    }

    /**
     * Comprueba si la actividad origen todavía existe (en papelera o activa) para poder revertirse.
     */
    public function canBeReverted(): bool
    {
        if ($this->isReverted()) {
            return false;
        }

        return $this->sourceActivity !== null;
    }

    /**
     * Devuelve un resumen legible de elementos absorbidos en la fusión.
     *
     * @return array<int, string>
     */
    public function getSummaryBadges(): array
    {
        $snap = $this->snapshot ?? [];
        $badges = [];

        $counts = [
            'added_link_urls' => ['enlace', 'enlaces'],
            'attachment_ids'  => ['adjunto', 'adjuntos'],
            'note_ids'        => ['nota', 'notas'],
            'children_ids'    => ['subactividad', 'subactividades'],
            'time_log_ids'    => ['reg. tiempo', 'regs. tiempo'],
            'tag_ids'         => ['etiqueta', 'etiquetas'],
            'assignment_ids'  => ['asignación', 'asignaciones'],
        ];

        foreach ($counts as $key => [$singular, $plural]) {
            $n = is_array($snap[$key] ?? null) ? count($snap[$key]) : 0;
            if ($n > 0) {
                $badges[] = "{$n} " . ($n === 1 ? $singular : $plural);
            }
        }

        if (!empty($snap['appended_description_block'])) {
            $badges[] = 'descripción';
        }
        if (!empty($snap['appended_observations_block'])) {
            $badges[] = 'observaciones';
        }

        return $badges;
    }
}
