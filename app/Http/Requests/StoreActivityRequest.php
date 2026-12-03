<?php

// SPDX-License-Identifier: AGPL-3.0-or-later
// Copyright (c) 2022-2026 pbenav <info@sientia.com>

namespace App\Http\Requests;

use App\Models\Activity;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Http\UploadedFile;

class StoreActivityRequest extends FormRequest
{
    /**
     * Determine if the user is authorized to make this request.
     */
    public function authorize(): bool
    {
        $team = $this->route('team');
        $activity = $this->route('activity');

        if ($this->boolean('create_as_parallel')) {
            return auth()->user()->can('view', $team) && auth()->user()->can('create', [Activity::class, $team]);
        }

        if ($activity) {
            return auth()->user()->can('view', $team) && auth()->user()->can('update', $activity);
        }

        return auth()->user()->can('view', $team) && auth()->user()->can('create', [Activity::class, $team]);
    }

    /**
     * Get the validation rules that apply to the request.
     */
    public function after(): array
    {
        return [
            function (\Illuminate\Validation\Validator $validator) {
                if ($this->hasFile('attachments')) {
                    $team = $this->route('team');
                    $totalUploadSize = collect($this->file('attachments'))->sum(fn($file) => $file->getSize());
                    if (!$team->hasAvailableQuota($totalUploadSize)) {
                        $validator->errors()->add('attachments', '⚠️ El equipo ha alcanzado su límite de almacenamiento. Libera espacio para subir más archivos.');
                    }
                }
            }
        ];
    }

    public function rules(): array
    {
        $team = $this->route('team');
        $activityTypes = array_keys(Activity::SUBTYPES);

        $rules = [
            'create_as_parallel' => 'nullable|boolean',
            'type' => [
                $this->isMethod('post') ? 'required' : 'nullable',
                'string',
                Rule::in($activityTypes)
            ],
            'title' => 'required|string|max:255',
            'description' => 'nullable|string',
            'visibility' => 'required|in:public,private,semi-private',
            'priority' => 'required|in:low,medium,high,critical',
            'urgency' => 'nullable|in:low,medium,high,critical',
            'auto_priority' => 'nullable|boolean',
            'progress_percentage' => 'nullable|integer|min:0|max:100',
            'due_date' => 'nullable|date',
            'scheduled_date' => 'nullable|date',
            'assigned_to' => 'nullable|array',
            'assigned_to.*' => 'integer|exists:users,id',
            'assigned_groups' => 'nullable|array',
            'assigned_groups.*' => 'integer|exists:groups,id',
            'parent_id' => [
                'nullable',
                Rule::exists('activities', 'id')->where('team_id', $team->id),
            ],
            'is_timeline_locked' => 'nullable|boolean',
            'is_autoprogrammable' => 'nullable|boolean',
            'autoprogram_settings' => 'nullable|array',
            'autoprogram_settings.*' => 'nullable',
            'expediente_id' => [
                'nullable',
                Rule::exists('expedientes', 'id')->where('team_id', $team->id),
            ],
            'folder_id' => [
                'nullable',
                Rule::exists('team_folders', 'id')->where('team_id', $team->id),
            ],
            'circuit_template_id' => [
                'nullable',
                Rule::exists('circuit_templates', 'id')->where('team_id', $team->id),
            ],
            'start_circuit_now' => 'nullable|boolean',
            'is_template' => 'nullable|boolean',
            'kanban_column_id' => [
                'nullable',
                Rule::exists('kanban_columns', 'id')->where('team_id', $team->id),
            ],
            'kanban_order' => 'nullable|integer',
            'matrix_order' => 'nullable|integer',
            'tags' => 'nullable|array',
            'tags.*' => 'string|max:100',
            'metadata' => 'nullable|array',
            'metadata.*' => 'nullable',
            'attachments' => 'nullable|array',
            'attachments.*' => 'file|max:' . (UploadedFile::getMaxFilesize() / 1024),
            'receipt_files' => 'nullable|array',
            'receipt_files.*' => 'file|max:' . (UploadedFile::getMaxFilesize() / 1024),
            'receipt_type' => 'nullable|string|max:64',
            'receipt_amount' => 'nullable|numeric|min:0|max:999999.99',
            'receipt_label' => 'nullable|string|max:255',
            'drive_attachments' => 'nullable|string',
        ];

        // -------------------------------------------------------------
        // INYECCIÓN DINÁMICA DE REGLAS BASADA EN PLANTILLAS JSON
        // -------------------------------------------------------------
        $type = $this->input('type');
        if (!$type && $this->route('activity')) {
            $type = $this->route('activity')->type;
        }

        if ($type && array_key_exists($type, Activity::SUBTYPES)) {
            $loader = app(\App\Services\TemplateLoader::class);
            $template = $loader->getTemplate($type);

            if ($template && isset($template['properties'])) {
                $requiredFields = $template['required'] ?? [];

                foreach ($template['properties'] as $key => $propRules) {
                    $fieldRules = [];

                    // 1. Required o Nullable
                    $isPropRequired = in_array($key, $requiredFields, true) || (isset($propRules['required']) && $propRules['required'] === true);
                    
                    if ($isPropRequired) {
                        // Solo exigimos required absoluto si es un POST y no hay default
                        // (Si hay default, se autocompletará luego en el service, o podemos dejarlo required)
                        $fieldRules[] = isset($propRules['default']) ? 'nullable' : 'required';
                    } else {
                        $fieldRules[] = 'nullable';
                    }

                    // 2. Tipos base
                    $propType = $propRules['type'] ?? 'string';
                    switch ($propType) {
                        case 'string':
                            $fieldRules[] = 'string';
                            break;
                        case 'integer':
                            $fieldRules[] = 'integer';
                            break;
                        case 'number':
                            $fieldRules[] = 'numeric';
                            break;
                        case 'boolean':
                            $fieldRules[] = 'boolean';
                            break;
                        case 'array':
                            $fieldRules[] = 'array';
                            break;
                    }

                    // 3. Enum
                    if (isset($propRules['enum']) && is_array($propRules['enum'])) {
                        $fieldRules[] = Rule::in($propRules['enum']);
                    }

                    // 4. Reglas extra de validación del sistema antiguo (ej: URL o exists)
                    // Para mantener compatibilidad estricta con el diseño anterior que validaba en la BD
                    if ($key === 'url') {
                        $fieldRules[] = 'url';
                        $fieldRules[] = 'max:1000';
                    }
                    if ($key === 'service_id') {
                        $fieldRules[] = Rule::exists('services', 'id')->where('team_id', $team->id);
                    }
                    if ($key === 'skill_id') {
                        $fieldRules[] = 'exists:skills,id';
                    }

                    // Determinar si la regla debe aplicarse en la raíz o dentro del array metadata
                    $isBaseField = in_array($key, ['title', 'description', 'status', 'url', 'priority', 'urgency', 'progress_percentage', 'due_date', 'scheduled_date']);
                    $ruleKey = $isBaseField ? $key : "metadata.{$key}";

                    $rules[$ruleKey] = $fieldRules;
                }
            }
        }

        return $rules;
    }
}
