<?php

namespace App\Http\Controllers\Microsite;

use App\Http\Controllers\Controller;
use App\Models\Microsite;
use App\Models\MicrositeFolder;
use App\Models\Team;
use App\Services\Microsite\MicrositeContentService;
use Illuminate\Http\Request;

/**
 * Controlador público para la visualización de micrositios accesibles sin autenticación.
 *
 * Proporciona un directorio de micrositios públicos con búsqueda y filtrado por equipo,
 * así como la visualización individual de cada micrositio con procesamiento de contenido
 * HTML/CSS a través de MicrositeContentService. Contabiliza las visitas incrementando
 * el contador de vistas.
 *
 * Rutas asociadas:
 *   - GET /microsites/directory
 *   - GET /microsites/{slug}
 */
class PublicMicrositeController extends Controller
{
    /**
     * Muestra el directorio público de todos los micrositios publicados.
     *
     * Incluye la lista paginada con búsqueda por título y ciudad, y los micrositios
     * con coordenadas para visualización en mapa.
     *
     * @param Request $request Parámetro opcional 'q' para búsqueda
     * @return \Illuminate\View\View
     */
    public function directory(Request $request)
    {
        $selectedFolder = $request->query('folder');
        $selectedTeam   = $request->query('team');
        $groupBy        = in_array($request->query('group'), ['folder', 'team', 'user'], true)
            ? $request->query('group')
            : 'none';

        $baseFilter = function ($query) use ($request, $selectedFolder, $selectedTeam) {
            $query->where('is_published', true)
                ->whereHas('team', function ($q) {
                    $q->where('settings->microsites_enabled', true);
                });

            if ($request->filled('q')) {
                $search = trim($request->q);
                $query->where(function ($sub) use ($search) {
                    $sub->where('title', 'like', '%' . $search . '%')
                        ->orWhere('city', 'like', '%' . $search . '%')
                        ->orWhereHas('folder', fn ($fq) => $fq->where('name', 'like', '%' . $search . '%'))
                        ->orWhereHas('team', fn ($tq) => $tq->where('name', 'like', '%' . $search . '%'))
                        ->orWhereHas('user', fn ($uq) => $uq->where('name', 'like', '%' . $search . '%'));
                });
            }

            if ($selectedFolder === 'none') {
                $query->whereNull('folder_id');
            } elseif (!empty($selectedFolder) && is_numeric($selectedFolder)) {
                $query->where('folder_id', (int) $selectedFolder);
            }

            if (!empty($selectedTeam) && is_numeric($selectedTeam)) {
                $query->where('team_id', (int) $selectedTeam);
            }
        };

        $query = Microsite::query()->with(['team', 'user', 'folder']);
        $baseFilter($query);

        $microsites = $query->orderBy('sort_order')->latest()->paginate($groupBy !== 'none' ? 60 : 24)->withQueryString();

        // Micrositios con coordenadas para el mapa (respetando los filtros activos)
        $mapQuery = Microsite::query()
            ->whereNotNull('latitude')
            ->whereNotNull('longitude')
            ->with(['team', 'folder']);
        $baseFilter($mapQuery);
        $mapMicrosites = $mapQuery->get();

        // Carpetas temáticas públicas con al menos 1 micrositio publicado
        $folders = MicrositeFolder::query()
            ->whereHas('microsites', function ($q) {
                $q->where('is_published', true)
                    ->whereHas('team', fn ($tq) => $tq->where('settings->microsites_enabled', true));
            })
            ->with('team:id,name')
            ->withCount(['microsites as published_microsites_count' => function ($q) {
                $q->where('is_published', true)
                    ->whereHas('team', fn ($tq) => $tq->where('settings->microsites_enabled', true));
            }])
            ->orderBy('sort_order')
            ->orderBy('name')
            ->get();

        // Equipos con al menos 1 micrositio publicado
        $teams = Team::query()
            ->where('settings->microsites_enabled', true)
            ->whereHas('microsites', fn ($q) => $q->where('is_published', true))
            ->orderBy('name')
            ->get(['id', 'name']);

        return view('microsites.public.directory', compact(
            'microsites',
            'mapMicrosites',
            'folders',
            'teams',
            'selectedFolder',
            'selectedTeam',
            'groupBy'
        ));
    }

    /**
     * Muestra un micrositio público individual por su slug.
     *
     * Verifica que el micrositio esté publicado y que el equipo aún tenga habilitada
     * la función de micrositios. Incrementa el contador de vistas y procesa el contenido
     * HTML/CSS mediante MicrositeContentService.
     *
     * @param string $slug Identificador único del micrositio
     * @return \Illuminate\View\View
     * @throws \Illuminate\Contracts\Container\BindingResolutionException
     */
    public function show(string $slug)
    {
        $microsite = Microsite::where('slug', $slug)
            ->where('is_published', true)
            ->firstOrFail();

        // Check if the team still allows it
        if (!($microsite->team->settings['microsites_enabled'] ?? false)) {
            abort(404);
        }

        // Increment views
        $microsite->increment('views');

        $prepared = app(MicrositeContentService::class)->prepareMicrosite($microsite);
        $htmlContent = $prepared['html'];
        $cssContent = $prepared['css'];
        $usesTailwind = $prepared['uses_tailwind'];

        return view('microsites.public.show', compact('microsite', 'htmlContent', 'cssContent', 'usesTailwind'));
    }
}
