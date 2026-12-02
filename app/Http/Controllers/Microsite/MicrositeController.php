<?php

namespace App\Http\Controllers\Microsite;

use App\Http\Controllers\Controller;
use App\Models\Microsite;
use App\Models\MicrositeFolder;
use App\Models\Team;
use Illuminate\Http\Request;
use App\Http\Requests\Microsite\StoreMicrositeRequest;
use App\Http\Requests\Microsite\UpdateMicrositeRequest;

/**
 * Controlador de administración de micrositios dentro de un equipo.
 *
 * Permite a los usuarios con permisos crear, editar, listar y eliminar micrositios
 * vinculados a un equipo. Incluye verificación de permisos a nivel de equipo y pivot
 * (allow_microsites). Los micrositios almacenan HTML, CSS y metadatos de publicación.
 *
 * Rutas asociadas:
 *   - GET /teams/{team}/microsites
 *   - GET /teams/{team}/microsites/create
 *   - POST /teams/{team}/microsites
 *   - GET /teams/{team}/microsites/{microsite}/edit
 *   - PUT/PATCH /teams/{team}/microsites/{microsite}
 *   - DELETE /teams/{team}/microsites/{microsite}
 */
class MicrositeController extends Controller
{
    /**
     * Muestra la lista de micrositios del usuario dentro de un equipo.
     *
     * Verifica que los micrositios estén habilitados para el equipo y que el usuario
     * tenga permiso de gestión de micrositios.
     *
     * @param Team $team
     * @return \Illuminate\View\View
     */
    public function index(Request $request, Team $team)
    {
        $user = auth()->user();
        
        // Comprobar permiso a nivel de equipo y usuario
        if (!($team->settings['microsites_enabled'] ?? false) || !$user->teams()->where('team_id', $team->id)->first()->pivot->allow_microsites) {
            abort(403, 'No tienes permiso para gestionar micrositios.');
        }

        $selectedFolder = $request->query('folder');
        $groupByFolder = $request->boolean('group');

        $folders = MicrositeFolder::where('team_id', $team->id)
            ->withCount(['microsites as user_microsites_count' => function ($q) use ($user) {
                $q->where('user_id', $user->id);
            }])
            ->orderBy('sort_order')
            ->orderBy('name')
            ->get();

        $query = Microsite::where('team_id', $team->id)
            ->where('user_id', $user->id)
            ->with('folder');

        if ($selectedFolder === 'none') {
            $query->whereNull('folder_id');
        } elseif (!empty($selectedFolder) && is_numeric($selectedFolder)) {
            $query->where('folder_id', (int) $selectedFolder);
        }

        $totalCount = Microsite::where('team_id', $team->id)
            ->where('user_id', $user->id)
            ->count();

        $unfiledCount = Microsite::where('team_id', $team->id)
            ->where('user_id', $user->id)
            ->whereNull('folder_id')
            ->count();

        $microsites = $query->orderBy('sort_order')->latest()->paginate($groupByFolder ? 60 : 15)->withQueryString();

        return view('microsites.index', compact(
            'team',
            'microsites',
            'folders',
            'selectedFolder',
            'groupByFolder',
            'totalCount',
            'unfiledCount'
        ));
    }

    /**
     * Muestra el formulario de creación de un nuevo micrositio.
     *
     * Verifica los permisos de micrositios del usuario y equipo.
     *
     * @param Team $team
     * @return \Illuminate\View\View
     */
    public function create(Team $team)
    {
        $user = auth()->user();
        if (!($team->settings['microsites_enabled'] ?? false) || !$user->teams()->where('team_id', $team->id)->first()->pivot->allow_microsites) {
            abort(403, 'No tienes permiso para gestionar micrositios.');
        }

        $folders = MicrositeFolder::where('team_id', $team->id)->orderBy('sort_order')->orderBy('name')->get();

        return view('microsites.create', compact('team', 'folders'));
    }

    /**
     * Crea un nuevo micrositio para el usuario autenticado.
     *
     * Utiliza StoreMicrositeRequest para la validación. Asocia el micrositio al equipo
     * y al usuario actual, y determina el estado de publicación.
     *
     * @param StoreMicrositeRequest $request
     * @param Team $team
     * @return \Illuminate\Http\RedirectResponse
     */
    public function store(StoreMicrositeRequest $request, Team $team)
    {
        $data = $request->validated();
        $data['team_id'] = $team->id;
        $data['user_id'] = auth()->id();
        $data['is_published'] = $request->boolean('is_published');
        $data['sort_order'] = ((int) Microsite::where('team_id', $team->id)->where('user_id', auth()->id())->max('sort_order')) + 1;
        
        // No purificamos el HTML ni el CSS porque rompería las clases de Tailwind y la estructura
        // Al ser usuarios autenticados y con permiso de equipo, confiamos en su input de código.

        Microsite::create($data);

        return redirect()->route('teams.microsites.index', $team)->with('success', 'Micrositio creado correctamente.');
    }

    /**
     * Muestra el formulario de edición de un micrositio existente.
     *
     * Verifica que el micrositio pertenezca al usuario autenticado y al equipo.
     *
     * @param Team $team
     * @param Microsite $microsite
     * @return \Illuminate\View\View
     */
    public function edit(Team $team, Microsite $microsite)
    {
        if ($microsite->user_id !== auth()->id() || $microsite->team_id !== $team->id) {
            abort(403);
        }

        $microsite->load(['images', 'folder']);
        $folders = MicrositeFolder::where('team_id', $team->id)->orderBy('sort_order')->orderBy('name')->get();

        return view('microsites.edit', compact('team', 'microsite', 'folders'));
    }

    /**
     * Actualiza un micrositio existente.
     *
     * Utiliza UpdateMicrositeRequest para la validación. Verifica la propiedad del micrositio.
     *
     * @param UpdateMicrositeRequest $request
     * @param Team $team
     * @param Microsite $microsite
     * @return \Illuminate\Http\RedirectResponse
     */
    public function update(UpdateMicrositeRequest $request, Team $team, Microsite $microsite)
    {
        if ($microsite->user_id !== auth()->id() || $microsite->team_id !== $team->id) {
            abort(403);
        }

        $data = $request->validated();
        $data['is_published'] = $request->boolean('is_published');

        // No purificamos el HTML ni el CSS para mantener las clases de Tailwind y estructura.

        $microsite->update($data);

        return redirect()->route('teams.microsites.index', $team)->with('success', 'Micrositio actualizado correctamente.');
    }

    /**
     * Elimina un micrositio.
     *
     * Solo el propietario del micrositio puede eliminarlo.
     *
     * @param Team $team
     * @param Microsite $microsite
     * @return \Illuminate\Http\RedirectResponse
     */
    public function destroy(Team $team, Microsite $microsite)
    {
        if ($microsite->user_id !== auth()->id() || $microsite->team_id !== $team->id) {
            abort(403);
        }

        $microsite->delete();

        return redirect()->route('teams.microsites.index', $team)->with('success', 'Micrositio eliminado correctamente.');
    }

    /**
     * Mueve uno o varios micrositios del usuario a una carpeta temática (o los saca a "Sin carpeta").
     */
    public function bulkMove(Request $request, Team $team)
    {
        $user = auth()->user();
        $membership = $user->teams()->where('team_id', $team->id)->first();
        if (!($team->settings['microsites_enabled'] ?? false) || !$membership || !$membership->pivot->allow_microsites) {
            abort(403, 'No tienes permiso para gestionar micrositios.');
        }

        $validated = $request->validate([
            'microsite_ids'   => 'required|array|min:1',
            'microsite_ids.*' => 'integer',
            'folder_id'       => 'nullable|integer',
        ]);

        $folder = null;
        if (!empty($validated['folder_id'])) {
            $folder = MicrositeFolder::where('team_id', $team->id)->find($validated['folder_id']);
            if (!$folder) {
                if ($request->expectsJson()) {
                    return response()->json(['success' => false, 'message' => 'La carpeta destino no existe en este equipo.'], 422);
                }
                return back()->with('error', 'La carpeta destino no existe en este equipo.');
            }
        }

        $ids = array_values(array_unique(array_map('intval', $validated['microsite_ids'])));

        $movedCount = \Illuminate\Support\Facades\DB::transaction(function () use ($team, $user, $ids, $folder) {
            return Microsite::where('team_id', $team->id)
                ->where('user_id', $user->id)
                ->whereIn('id', $ids)
                ->update(['folder_id' => $folder?->id]);
        });

        $destLabel = $folder ? trim(($folder->icon ? $folder->icon . ' ' : '') . $folder->name) : 'Sin carpeta';
        $message = $movedCount === 1
            ? "1 micrositio movido a «{$destLabel}»."
            : "{$movedCount} micrositios movidos a «{$destLabel}».";

        if ($request->expectsJson()) {
            return response()->json([
                'success'     => true,
                'moved_count' => $movedCount,
                'folder_id'   => $folder?->id,
                'folder_name' => $destLabel,
                'message'     => $message,
            ]);
        }

        return back()->with('success', $message);
    }

    /**
     * Elimina en lote varios micrositios del usuario autenticado dentro del equipo.
     */
    public function bulkDestroy(Request $request, Team $team)
    {
        $user = auth()->user();
        $membership = $user->teams()->where('team_id', $team->id)->first();
        if (!($team->settings['microsites_enabled'] ?? false) || !$membership || !$membership->pivot->allow_microsites) {
            abort(403, 'No tienes permiso para gestionar micrositios.');
        }

        $validated = $request->validate([
            'microsite_ids'   => 'required|array|min:1',
            'microsite_ids.*' => 'integer',
        ]);

        $ids = array_values(array_unique(array_map('intval', $validated['microsite_ids'])));

        $deletedCount = \Illuminate\Support\Facades\DB::transaction(function () use ($team, $user, $ids) {
            $items = Microsite::where('team_id', $team->id)
                ->where('user_id', $user->id)
                ->whereIn('id', $ids)
                ->get();

            foreach ($items as $item) {
                $item->delete();
            }

            return $items->count();
        });

        $message = $deletedCount === 1
            ? '1 micrositio eliminado correctamente.'
            : "{$deletedCount} micrositios eliminados correctamente.";

        if ($request->expectsJson()) {
            return response()->json([
                'success'       => true,
                'deleted_count' => $deletedCount,
                'message'       => $message,
            ]);
        }

        return back()->with('success', $message);
    }

    /**
     * Guarda el orden personalizado de los micrositios del usuario dentro del equipo.
     */
    public function reorder(Request $request, Team $team)
    {
        $user = auth()->user();
        $membership = $user->teams()->where('team_id', $team->id)->first();
        if (!($team->settings['microsites_enabled'] ?? false) || !$membership || !$membership->pivot->allow_microsites) {
            abort(403, 'No tienes permiso para gestionar micrositios.');
        }

        $validated = $request->validate([
            'ordered_ids'   => 'required|array|min:1',
            'ordered_ids.*' => 'integer',
        ]);

        $orderedIds = array_values(array_unique(array_map('intval', $validated['ordered_ids'])));

        \Illuminate\Support\Facades\DB::transaction(function () use ($team, $user, $orderedIds) {
            foreach ($orderedIds as $index => $id) {
                Microsite::where('team_id', $team->id)
                    ->where('user_id', $user->id)
                    ->where('id', $id)
                    ->update(['sort_order' => $index + 1]);
            }
        });

        return response()->json([
            'success' => true,
            'message' => 'Orden de micrositios guardado.',
        ]);
    }
}
