<?php

// SPDX-License-Identifier: AGPL-3.0-or-later
// Copyright (c) 2022-2026 pbenav <info@sientia.com>

namespace App\View\Components\Teams;

use App\Models\Team;
use App\Traits\ProvidesActivityCreationMenu;
use Illuminate\Contracts\View\View;
use Illuminate\View\Component;

class NewActivityButton extends Component
{
    use ProvidesActivityCreationMenu;

    public Team $team;
    public array $activityTypes;
    public string $selectTypeUrl;
    public string $label;
    public bool $showImport;
    public string $align;
    public string $labelVisibilityClass;

    public function __construct(
        Team $team,
        ?string $label = null,
        bool $showImport = false,
        string $align = 'left',
        ?int $expedienteId = null,
        string $labelVisibility = 'sm'
    ) {
        $this->team = $team;
        $extra = $expedienteId ? ['expediente_id' => $expedienteId] : [];
        $this->activityTypes = $this->buildActivityCreationTypes($team, auth()->user(), $extra);
        $this->selectTypeUrl = route('teams.activities.create', array_merge(['team' => $team], $extra));
        $this->label = $label ?: __('teams.new_activity');
        $this->showImport = $showImport && $this->canImportActivities($team, auth()->user());
        $this->align = $align === 'right' ? 'right' : 'left';
        $this->labelVisibilityClass = match ($labelVisibility) {
            'always' => 'inline',
            'lg'     => 'hidden lg:inline',
            default  => 'hidden sm:inline',
        };
    }

    public function render(): View
    {
        return view('components.teams.new-activity-button');
    }
}
