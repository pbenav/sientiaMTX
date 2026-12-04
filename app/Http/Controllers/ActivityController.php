<?php

// SPDX-License-Identifier: AGPL-3.0-or-later
// Copyright (c) 2022-2026 pbenav <info@sientia.com>

namespace App\Http\Controllers;

use App\Http\Requests\StoreActivityRequest;
use App\Models\Activity;
use App\Models\ActivityAttachment;
use App\Models\ActivityNote;
use App\Models\Team;
use App\Services\ActivityService;
use App\Traits\HandlesPersistentFilters;
use App\Traits\ProvidesActivityCreationMenu;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;

/**
 * Controlador principal de Actividades.
 *
 * Maneja el ciclo de vida completo de actividades:
 *   - Listado con filtros persistentes y paginación
 *   - Creación, edición, eliminación
 *   - Cambio de estado rápido
 *   - Archivo/Desarchivo
 *   - Conversión entre tipos (task→document→note, etc.)
 *   - Fusión de actividades deprecadas
 *   - Restauración de metadatos de versiones convertidas
 *
 * Delegación: toda la lógica de negocio va a ActivityService.
 */
class ActivityController extends Controller
{
    use HandlesPersistentFilters, ProvidesActivityCreationMenu;

    /**
     * Servicio de actividades para delegar lógica de negocio.
     */
    protected ActivityService $activityService;

    /**
     * Inyecta el servicio de actividades.
     */
    public function __construct(ActivityService $activityService)
    {
        $this->activityService = $activityService;
    }

    /**
     * Listado unificado de actividades con filtros persistentes, paginación y datos para formularios.
     *
     * @param  Request  $request
     * @param  Team  $team
     * @return \Illuminate\View\View
     */
    public function index(Request $request, Team $team)
    {
        if (auth()->user()->cannot('view', $team)) {
            return redirect()->back()->with('warning', __('teams.unauthorized_access'));
        }

        // Filtros persistentes
        $filters = $this->getPersistentFilters($request, 'activities', [
            'type', 'status', 'priority', 'search', 'expediente_id', 'tag', 'archived',
            'assigned_to', 'skill_id', 'template_type', 'per_page', 'appointments'
        ]);

        $sort = $request->get('sort', 'due_date');
        $dir  = $request->get('direction', 'asc');

        $perPage = (int) ($filters['per_page'] ?? 15);
        if (!in_array($perPage, [10, 15, 20, 30, 50, 100])) {
            $perPage = 15;
        }

        $activities = $this->activityService->paginate($team, $filters, $perPage, $sort, $dir)->withQueryString();

        // Agrupación de citas previas en la cabecera cuando corresponda (página 1, filtro de citas por defecto y sin filtro de tipo excluyente)
        $typeFilter = $filters['type'] ?? [];
        $hasMeetingType = empty($typeFilter) || (is_array($typeFilter) ? in_array('meeting', $typeFilter) : $typeFilter === 'meeting');
        $shouldShowGroupedAppointments = empty($filters['appointments'])
            && $hasMeetingType
            && $activities->currentPage() === 1;

        $groupedAppointmentsCount = 0;
        $groupedAppointments = collect();

        if ($shouldShowGroupedAppointments) {
            $groupedAppointmentsCount = $this->activityService->countAppointments($team, $filters);
            if ($groupedAppointmentsCount > 0) {
                $groupedAppointments = $this->activityService->getGroupedAppointments($team, $filters, 15, $sort, $dir);
            }
        }

        $members = $team->members()->orderBy('name')->get();
        $skills = \App\Models\Skill::forTeam($team->id)->orderBy('name')->get();
        $expedientes = $team->expedientes()->orderBy('title')->get();

        $allStatusesWithTypes = \App\Services\ActivityStatusManager::getAllStatusesWithTypes();
        return view('teams.activities.index', compact(
            'team', 'activities', 'filters', 'sort', 'dir', 'members', 'skills', 'expedientes',
            'allStatusesWithTypes', 'groupedAppointmentsCount', 'groupedAppointments', 'shouldShowGroupedAppointments'
        ));
    }

    /**
     * Búsqueda de actividades de tipo 'task' para autocompletado AJAX.
     *
     * Devuelve JSON con id, texto descriptivo y estado.
     * Soporta filtrado por nivel jerárquico, exclusión de threads de foro y término de búsqueda.
     *
     * @param  Request  $request
     * @param  Team  $team
     * @return \Illuminate\Http\JsonResponse
     */
    public function search(Request $request, Team $team)
    {
        $queryTerm = $request->input('query');
        $excludeId = $request->input('exclude_id');

        if (auth()->user()->cannot('view', $team)) {
            return response()->json([]);
        }

        $q = $team->activities()
            ->whereIn('type', array_keys(Activity::SUBTYPES))
            ->where('is_archived', false)
            ->where('is_template', false)
            ->when($request->boolean('top_level_only'), fn($q) => $q->whereNull('parent_id'))
            ->when($request->boolean('exclude_forum_thread'), fn($q) => $q->whereDoesntHave('forumThread'))
            ->when($queryTerm, fn($q) => $q->where('title', 'like', '%' . $queryTerm . '%'))
            ->when($excludeId, fn($q) => $q->where('id', '!=', $excludeId))
            ->orderByRaw($queryTerm ? "CASE WHEN title LIKE ? THEN 0 ELSE 1 END, updated_at DESC" : "updated_at DESC",
                $queryTerm ? ['%' . $queryTerm . '%'] : [])
            ->limit(20);

        $activities = $q->get(['id', 'title', 'status', 'metadata', 'type']);

        return response()->json($activities->map(fn($a) => [
            'id'   => $a->id,
            'text' => '[' . $a->type_label . '] ' . $a->title . ' — ' . strtoupper($a->status_value ?? ($a->status ?? '')),
        ]));
    }

    /**
     * Muestra el selector de tipos de actividad o el formulario de creación según el tipo seleccionado.
     *
     * Si no se especifica tipo, muestra la vista de selección. Si se especifica, carga todos los
     * datos necesarios para el formulario: miembros, grupos, expedientes, actividades padre,
     * habilidades, servicios y opciones de prioridad.
     *
     * @param  Request  $request
     * @param  Team  $team
     * @return \Illuminate\View\View
     */
    public function create(Request $request, Team $team)
    {
        if (auth()->user()->cannot('view', $team) || auth()->user()->cannot('create', [Activity::class, $team])) {
            return redirect()->back()->with('warning', __('teams.unauthorized_access'));
        }

        $type = $request->get('type');

        // Si no se especifica tipo, mostramos la pantalla de selección
        if (!$type || !array_key_exists($type, Activity::SUBTYPES)) {
            $activityTypes = $this->buildActivityCreationTypes($team, auth()->user(), [
                'expediente_id' => $request->get('expediente_id'),
            ]);
            return view('teams.activities.select_type', compact('team', 'activityTypes'));
        }

        if ($type === 'allowance' && !auth()->user()->hasAllowancesEnabledForTeam($team->id)) {
            return redirect()->route('teams.activities.index', $team)
                ->with('warning', 'El módulo de Dietas y Desplazamientos no está habilitado para tu cuenta en este equipo.');
        }

        // Temporal escape hatch for heavy views with multiple large dropdowns
        ini_set('memory_limit', '256M');

        // Cargar datos necesarios para el formulario
        $members = $team->members()->select('users.id', 'users.name', 'users.email')->orderBy('users.name')->get();
        $groups  = $team->groups()->with('users:id')->select('groups.id', 'groups.name')->orderBy('groups.name')->get();
        $expedientes = $team->expedientes()->select('expedientes.id', 'expedientes.code', 'expedientes.title')->orderBy('expedientes.title')->get();

        // Actividades padre disponibles para jerarquía (no circulares ni citas previas)
        $parentActivities = Activity::with(['creator:id,name', 'assignedUser:users.id,users.name', 'expediente:id,code'])
            ->byTeam($team->id)
            ->active()
            ->whereNotAppointmentActivity()
            ->where('is_template', false)
            ->select('id', 'title', 'created_by_id', 'created_at', 'expediente_id')
            ->latest()
            ->limit(100)
            ->get();

        $skills = \App\Models\Skill::forTeam($team->id)->orderBy('name')->get();
        $services = $team->services()->orderBy('name')->get();
        $priorities = ['low' => 'Baja', 'medium' => 'Media', 'high' => 'Alta', 'critical' => 'Crítica'];
        $circuitTemplates = $team->circuitTemplates()->active()->forTarget('activity')->get();

        return view('teams.activities.create', compact('team', 'type', 'members', 'groups', 'expedientes', 'parentActivities', 'skills', 'services', 'priorities', 'circuitTemplates'));
    }

    /**
     * Almacena una nueva actividad, verificando cuota de almacenamiento del equipo.
     *
     * @param  StoreActivityRequest  $request
     * @param  Team  $team
     * @return \Illuminate\Http\RedirectResponse
     */
    public function store(\App\Http\Requests\StoreActivityRequest $request, \App\Models\Team $team)
    {
        $validated = $request->validated();
        $type = $validated['type'];

        if ($type === 'allowance' && !auth()->user()->hasAllowancesEnabledForTeam($team->id)) {
            abort(403, 'El módulo de Dietas y Desplazamientos no está habilitado para tu cuenta en este equipo.');
        }

        $validated['auto_priority'] = $request->boolean('auto_priority');

        $activity = $this->activityService->create(
            $team,
            $type,
            $validated,
            $request->file('attachments') ?? [],
            $request->input('drive_attachments')
        );

        return redirect()->route('teams.activities.show', [$team, $activity])
            ->with('success', __('activities.created_success'));
    }

    /**
     * Muestra el detalle completo de una actividad con notas e historial de cambios.
     *
     * @param  Team  $team
     * @param  Activity  $activity
     * @return \Illuminate\View\View
     */
    public function show(Team $team, Activity $activity)
    {
        if ($activity->team_id !== $team->id) {
            return redirect()->route('teams.dashboard', $team)->with('warning', __('activities.not_found_in_team'));
        }

        if (auth()->user()->cannot('view', $activity)) {
            abort(403, 'No tienes permiso para ver esta actividad.');
        }

        $activity = $activity->asSubtype();
        $notes = $activity->notes()->with('user')->get();
        $histories = $activity->histories()->with('user')->get();

        return view('teams.activities.show', compact('team', 'activity', 'notes', 'histories'));
    }

    /**
     * Muestra el formulario de edición de una actividad con todos los datos para dropdowns y plantillas.
     *
     * Carga la plantilla correspondiente al tipo de actividad para determinar estados permitidos.
     *
     * @param  Team  $team
     * @param  Activity  $activity
     * @return \Illuminate\View\View
     */
    public function edit(Team $team, Activity $activity)
    {
        if ($activity->team_id !== $team->id) {
            return redirect()->route('teams.dashboard', $team)->with('warning', __('activities.not_found'));
        }

        if (auth()->user()->cannot('update', $activity)) {
            abort(403, 'No tienes permiso para modificar esta actividad.');
        }

        // Temporal escape hatch for heavy views with multiple large dropdowns
        ini_set('memory_limit', '256M');

        $activity = $activity->asSubtype();
        $members = $team->members()->select('users.id', 'users.name', 'users.email')->orderBy('users.name')->get();
        $groups  = $team->groups()->with('users:id')->select('groups.id', 'groups.name')->orderBy('groups.name')->get();
        $expedientes = $team->expedientes()->select('expedientes.id', 'expedientes.code', 'expedientes.title')->orderBy('expedientes.title')->get();


        $parentActivities = Activity::with(['creator:id,name', 'assignedUser:users.id,users.name', 'expediente:id,code'])
            ->byTeam($team->id)
            ->active()
            ->whereNotAppointmentActivity()
            ->where('id', '!=', $activity->id)
            ->where('is_template', false)
            ->select('id', 'title', 'created_by_id', 'created_at', 'expediente_id')
            ->latest()
            ->limit(100)
            ->get();

        $skills = \App\Models\Skill::forTeam($team->id)->orderBy('name')->get();
        $services = $team->services()->orderBy('name')->get();
        $priorities = ['low' => 'Baja', 'medium' => 'Media', 'high' => 'Alta', 'critical' => 'Crítica'];
        $allStatusesWithTypes = \App\Services\ActivityStatusManager::getAllStatusesWithTypes();
        $circuitTemplates = $team->circuitTemplates()->active()->forTarget('activity')->get();

        return view('teams.activities.edit', compact('team', 'activity', 'members', 'groups', 'expedientes', 'parentActivities', 'skills', 'services', 'priorities', 'allStatusesWithTypes', 'circuitTemplates'));    }

    /**
     * Actualiza una actividad, verificando cuota de almacenamiento y protegiendo integridad de acuerdos firmados.
     *
     * Si la actividad es un acuerdo con firmas vigentes, descarta el campo 'terms' del payload
     * para evitar modificar términos ya firmados.
     *
     * @param  StoreActivityRequest  $request
     * @param  Team  $team
     * @param  Activity  $activity
     * @return \Illuminate\Http\RedirectResponse
     */
    public function update(\App\Http\Requests\StoreActivityRequest $request, \App\Models\Team $team, \App\Models\Activity $activity, \App\Actions\Activities\UpdateActivityAction $updateAction)
    {
        if ($activity->team_id !== $team->id) {
            return redirect()->route('teams.dashboard', $team)->with('warning', __('activities.not_found'));
        }

        $isParallel = $request->boolean('create_as_parallel');

        if (!$isParallel && auth()->user()->cannot('update', $activity)) {
            abort(403, 'No tienes permiso para modificar esta actividad.');
        }

        if ($isParallel && auth()->user()->cannot('create', [\App\Models\Activity::class, $team])) {
            abort(403, 'No tienes permiso para crear actividades en este equipo.');
        }

        $validated = $request->validated();
        
        $result = $updateAction->execute($team, $activity, $validated, $request, $isParallel);

        if ($isParallel) {
            return redirect()->route('teams.activities.show', ['team' => $team, 'activity' => $result])
                ->with('success', '✨ Actividad paralela creada con éxito para la misma fecha y hora sin modificar la original.');
        }

        $tab = $request->input('tab', 'general');
        return redirect()->route('teams.activities.show', ['team' => $team, 'activity' => $activity, 'tab' => $tab])
            ->with('success', __('activities.updated_success'));
    }

    /**
     * Elimina (soft-delete) una actividad.
     *
     * @param  Team  $team
     * @param  Activity  $activity
     * @return \Illuminate\Http\RedirectResponse
     */
    public function destroy(Team $team, Activity $activity)
    {
        if ($activity->team_id !== $team->id) {
            return redirect()->route('teams.dashboard', $team)->with('warning', __('activities.not_found'));
        }

        if (auth()->user()->cannot('delete', $activity)) {
            abort(403, 'No tienes permiso para eliminar esta actividad.');
        }

        $this->activityService->delete($activity);

        return redirect()->route('teams.activities.index', $team)
            ->with('success', __('activities.deleted_success'));
    }

    /**
     * Archiva una actividad.
     *
     * @param  Team  $team
     * @param  Activity  $activity
     * @return \Illuminate\Http\RedirectResponse
     */
    public function archive(Team $team, Activity $activity)
    {
        if (auth()->user()->cannot('archive', $activity)) {
            $message = __('teams.unauthorized_access');
            if (request()->expectsJson() || request()->ajax()) {
                return response()->json(['success' => false, 'message' => $message], 403);
            }
            return back()->with('error', $message);
        }

        $this->activityService->archive($activity);

        return back()->with('success', __('activities.archived_success'));
    }

    /**
     * Desarchiva una actividad.
     *
     * @param  Team  $team
     * @param  Activity  $activity
     * @return \Illuminate\Http\RedirectResponse
     */
    public function unarchive(Team $team, Activity $activity)
    {
        if (auth()->user()->cannot('archive', $activity)) {
            $message = __('teams.unauthorized_access');
            if (request()->expectsJson() || request()->ajax()) {
                return response()->json(['success' => false, 'message' => $message], 403);
            }
            return back()->with('error', $message);
        }

        $this->activityService->unarchive($activity);

        return back()->with('success', __('activities.unarchived_success'));
    }

    /**
     * Modifica el estado de una actividad de forma rápida.
     *
     * @param  Request  $request
     * @param  Team  $team
     * @param  Activity  $activity
     * @return \Illuminate\Http\RedirectResponse|\Illuminate\Http\JsonResponse
     */
    public function changeStatus(Request $request, Team $team, Activity $activity)
    {
        if (auth()->user()->cannot('changeStatus', $activity)) {
            $message = __('activities.unauthorized_status_change');
            if ($request->expectsJson() || $request->ajax()) {
                return response()->json([
                    'success' => false,
                    'error'   => $message,
                    'message' => $message,
                ], 403);
            }

            return back()->with('error', $message);
        }

        $request->validate(['status' => 'required|string']);
        $this->activityService->changeStatus($activity, $request->get('status'));

        if ($request->expectsJson() || $request->ajax()) {
            return response()->json([
                'success' => true,
                'message' => __('activities.status_updated'),
                'status'  => $activity->fresh()->status_value,
            ]);
        }

        return back()->with('success', __('activities.status_updated'));
    }

    /**
     * Convierte una actividad a otro tipo (task→document→note, etc.), deprecando la versión anterior.
     *
     * @param  Request  $request
     * @param  Team  $team
     * @param  Activity  $activity
     * @param  \App\Actions\Activities\ConvertActivityAction  $action
     * @return \Illuminate\Http\RedirectResponse
     */
    public function convert(Request $request, Team $team, Activity $activity, \App\Actions\Activities\ConvertActivityAction $action)
    {
        if ($activity->team_id !== $team->id) {
            return redirect()->route('teams.dashboard', $team)->with('warning', __('activities.not_found'));
        }

        $request->validate([
            'type' => 'required|string|in:' . implode(',', array_keys(Activity::SUBTYPES)),
        ]);

        $newType = $request->get('type');
        $result = $action->execute($activity, $newType, auth()->user());

        if (!$result['success']) {
            return back()->with('error', $result['message']);
        }

        return redirect()->route('teams.activities.show', [$team, $result['activity']])
            ->with('success', $result['message']);
    }

    /**
     * Restaura una actividad que fue deprecada por conversión a otro tipo.
     *
     * Restablece el estado a 'pending', limpia metadatos de conversión y registra
     * el evento en el historial.
     *
     * @param  Team  $team
     * @param  Activity  $activity
     * @return \Illuminate\Http\RedirectResponse
     */
    public function restoreDeprecated(Team $team, Activity $activity)
    {
        if ($activity->team_id !== $team->id || !$activity->isDeprecatedByConversion()) {
            return back()->with('warning', __('activities.cannot_restore'));
        }

        if (auth()->user()->cannot('update', $activity)) {
            abort(403, 'No tienes permiso para restaurar esta actividad.');
        }

        $activity->is_archived = false;
        $status = $activity->status ?? [];
        $status['value'] = 'pending';
        unset($status['reason'], $status['converted_to_uuid'], $status['converted_at']);
        $activity->status = $status;

        $metadata = $activity->metadata ?? [];
        unset($metadata['converted_to_uuid'], $metadata['converted_to_id'], $metadata['is_deprecated']);
        $activity->metadata = $metadata;

        $activity->save();

        $activity->histories()->create([
            'user_id' => auth()->id(),
            'action' => 'restored_from_deprecation',
            'details' => json_encode(['note' => 'Actividad restaurada de estado deprecado por conversión'])
        ]);

        return redirect()->route('teams.activities.show', [$team, $activity])
            ->with('success', __('activities.restored_success'));
    }

    /**
     * Clona una actividad deprecada para crear un registro independiente limpio.
     *
     * @param  Team  $team
     * @param  Activity  $activity
     * @param  \App\Actions\Activities\CloneActivityAction  $action
     * @return \Illuminate\Http\RedirectResponse
     */
    public function cloneDeprecated(Team $team, Activity $activity, \App\Actions\Activities\CloneActivityAction $action)
    {
        if ($activity->team_id !== $team->id || !$activity->isDeprecatedByConversion()) {
            return back()->with('warning', __('activities.cannot_clone'));
        }

        if (auth()->user()->cannot('create', [Activity::class, $team])) {
            abort(403, 'No tienes permiso para crear actividades en este equipo.');
        }

        $cloned = $action->execute($activity, auth()->id());

        return redirect()->route('teams.activities.show', [$team, $cloned])
            ->with('success', __('activities.cloned_success'));
    }

    /**
     * Fusiona (Merge) notas y archivos de una actividad deprecada hacia otra actividad activa.
     *
     * @param  Request  $request
     * @param  Team  $team
     * @param  Activity  $activity
     * @param  \App\Actions\Activities\MergeActivityAction  $action
     * @return \Illuminate\Http\RedirectResponse
     */
    public function mergeDeprecated(Request $request, Team $team, Activity $activity, \App\Actions\Activities\MergeActivityAction $action)
    {
        if ($activity->team_id !== $team->id || !$activity->isDeprecatedByConversion()) {
            return back()->with('warning', __('activities.cannot_merge'));
        }

        $request->validate([
            'target_activity_id' => 'required|exists:activities,id',
        ]);

        $target = Activity::byTeam($team->id)->active()->where('id', $request->get('target_activity_id'))->firstOrFail();

        if (auth()->user()->cannot('update', $target)) {
            abort(403, 'No tienes permiso para modificar la actividad destino.');
        }

        $action->execute($activity, $target, auth()->id());

        return redirect()->route('teams.activities.show', [$team, $target])
            ->with('success', __('activities.merged_success'));
    }

    /**
     * Restaura metadatos y configuraciones de la versión original de una actividad convertida.
     *
     * Recupera campos genéricos y metadatos del ancestro, conservando los enlaces de conversión
     * para mantener la trazabilidad de "vidas pasadas". Registra el evento en el historial.
     *
     * @param  Request  $request
     * @param  Team  $team
     * @param  Activity  $activity
     * @return \Illuminate\Http\RedirectResponse
     */
    public function restoreMetadata(\Illuminate\Http\Request $request, \App\Models\Team $team, \App\Models\Activity $activity, \App\Actions\Activities\RestoreMetadataAction $action)
    {
        if ($activity->team_id !== $team->id) {
            abort(404);
        }

        if (auth()->user()->cannot('update', $activity)) {
            abort(403, 'No tienes permiso para modificar esta actividad.');
        }

        $ancestor = $activity->convertedFromActivity;

        if (!$ancestor) {
            return back()->with('error', 'No se encontró el historial de conversión original.');
        }

        $action->execute($activity, $ancestor);

        return back()->with('success', 'Metadatos y configuraciones de la versión original restaurados correctamente.');
    }

    /**
     * Reenvía el correo de invitación a un invitado externo de una reunión.
     *
     * @param  Request  $request
     * @param  Team     $team
     * @param  Activity $activity
     * @return \Illuminate\Http\JsonResponse
     */
    public function resendMeetingInvitation(\Illuminate\Http\Request $request, \App\Models\Team $team, \App\Models\Activity $activity, \App\Actions\Activities\ResendMeetingInvitationAction $action)
    {
        $request->validate(['email' => 'required|email']);

        if ($activity->team_id !== $team->id) {
            return response()->json(['error' => __('activities.not_found')], 404);
        }

        if (auth()->user()->cannot('update', $activity)) {
            return response()->json(['error' => 'No tienes permiso para gestionar invitaciones en esta actividad.'], 403);
        }

        if (!in_array($activity->type, ['meeting', 'reminder'])) {
            return response()->json(['error' => 'Esta actividad no admite invitaciones a destinatarios externos.'], 422);
        }

        $result = $action->execute($activity, $request->email);

        if (!$result['success']) {
            return response()->json(['error' => $result['error']], $result['code']);
        }

        return response()->json(['success' => true, 'message' => $result['message']]);
    }

    /**
     * Reordena la colección de enlaces de una actividad de tipo enlace.
     */
    public function reorderLinks(\Illuminate\Http\Request $request, \App\Models\Team $team, \App\Models\Activity $activity)
    {
        if ($activity->team_id !== $team->id || $activity->type !== 'link') {
            return response()->json(['success' => false, 'message' => __('activities.not_found')], 404);
        }

        if (auth()->user()->cannot('update', $activity)) {
            return response()->json(['success' => false, 'message' => 'No tienes permiso para modificar esta actividad.'], 403);
        }

        $validated = $request->validate([
            'links'         => 'required|array|min:1',
            'links.*.title' => 'nullable|string|max:500',
            'links.*.url'   => 'required|string|max:2048',
        ]);

        $normalized = [];
        foreach ($validated['links'] as $item) {
            $url = trim((string) ($item['url'] ?? ''));
            if ($url === '') {
                continue;
            }
            $title = trim((string) ($item['title'] ?? ''));
            $normalized[] = [
                'title' => $title !== '' ? $title : $url,
                'url'   => $url,
            ];
        }

        if (empty($normalized)) {
            return response()->json(['success' => false, 'message' => 'La lista de enlaces no puede quedar vacía.'], 422);
        }

        $metadata = is_array($activity->metadata) ? $activity->metadata : [];
        $metadata['links'] = $normalized;
        if (array_key_exists('url', $metadata)) {
            $metadata['url'] = $normalized[0]['url'];
        }

        $activity->metadata = $metadata;
        $activity->save();

        $activity->histories()->create([
            'user_id' => auth()->id(),
            'action'  => 'links_reordered',
            'notes'   => 'Orden de la colección de enlaces actualizado.',
        ]);

        return response()->json([
            'success' => true,
            'links'   => $normalized,
            'message' => __('Orden de enlaces guardado.'),
        ]);
    }
}


