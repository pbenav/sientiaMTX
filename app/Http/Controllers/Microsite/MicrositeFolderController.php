<?php

namespace App\Http\Controllers\Microsite;

use App\Http\Controllers\Controller;
use App\Models\MicrositeFolder;
use App\Models\Team;
use Illuminate\Http\Request;
use Illuminate\Support\Str;

class MicrositeFolderController extends Controller
{
    protected function authorizeMicrositesAccess(Team $team): void
    {
        $user = auth()->user();
        $membership = $user->teams()->where('team_id', $team->id)->first();
        if (!($team->settings['microsites_enabled'] ?? false) || !$membership || !$membership->pivot->allow_microsites) {
            abort(403, 'No tienes permiso para gestionar carpetas de micrositios.');
        }
    }

    protected function uniqueSlug(Team $team, string $name, ?int $ignoreId = null): string
    {
        $base = Str::slug($name) ?: 'carpeta';
        $slug = $base;
        $counter = 2;

        while (
            MicrositeFolder::where('team_id', $team->id)
                ->where('slug', $slug)
                ->when($ignoreId, fn ($q) => $q->where('id', '!=', $ignoreId))
                ->exists()
        ) {
            $slug = "{$base}-{$counter}";
            $counter++;
        }

        return $slug;
    }

    public function store(Request $request, Team $team)
    {
        $this->authorizeMicrositesAccess($team);

        $validated = $request->validate([
            'name'        => 'required|string|max:120',
            'description' => 'nullable|string|max:255',
            'color'       => ['nullable', 'string', 'max:20', 'regex:/^#[0-9a-fA-F]{3,8}$/'],
            'icon'        => 'nullable|string|max:24',
        ]);

        $cleanName = trim($validated['name']);
        $duplicate = MicrositeFolder::where('team_id', $team->id)
            ->whereRaw('LOWER(name) = ?', [mb_strtolower($cleanName)])
            ->exists();

        if ($duplicate) {
            if ($request->expectsJson()) {
                return response()->json([
                    'success' => false,
                    'message' => "Ya existe una carpeta llamada «{$cleanName}» en este equipo.",
                ], 422);
            }
            return back()->with('error', "Ya existe una carpeta llamada «{$cleanName}» en este equipo.");
        }

        $nextOrder = ((int) MicrositeFolder::where('team_id', $team->id)->max('sort_order')) + 1;

        $folder = MicrositeFolder::create([
            'team_id'     => $team->id,
            'user_id'     => auth()->id(),
            'name'        => $cleanName,
            'slug'        => $this->uniqueSlug($team, $cleanName),
            'description' => !empty($validated['description']) ? trim($validated['description']) : null,
            'color'       => $validated['color'] ?: '#ec4899',
            'icon'        => !empty($validated['icon']) ? trim($validated['icon']) : '📁',
            'sort_order'  => $nextOrder,
        ]);

        if ($request->expectsJson()) {
            return response()->json([
                'success' => true,
                'folder'  => $folder,
            ], 201);
        }

        return back()->with('success', "Carpeta «{$folder->name}» creada correctamente.");
    }

    public function update(Request $request, Team $team, MicrositeFolder $folder)
    {
        $this->authorizeMicrositesAccess($team);

        if ($folder->team_id !== $team->id) {
            abort(404);
        }

        $validated = $request->validate([
            'name'        => 'required|string|max:120',
            'description' => 'nullable|string|max:255',
            'color'       => ['nullable', 'string', 'max:20', 'regex:/^#[0-9a-fA-F]{3,8}$/'],
            'icon'        => 'nullable|string|max:24',
        ]);

        $cleanName = trim($validated['name']);
        $duplicate = MicrositeFolder::where('team_id', $team->id)
            ->where('id', '!=', $folder->id)
            ->whereRaw('LOWER(name) = ?', [mb_strtolower($cleanName)])
            ->exists();

        if ($duplicate) {
            if ($request->expectsJson()) {
                return response()->json([
                    'success' => false,
                    'message' => "Ya existe otra carpeta llamada «{$cleanName}» en este equipo.",
                ], 422);
            }
            return back()->with('error', "Ya existe otra carpeta llamada «{$cleanName}» en este equipo.");
        }

        $folder->update([
            'name'        => $cleanName,
            'slug'        => $this->uniqueSlug($team, $cleanName, $folder->id),
            'description' => !empty($validated['description']) ? trim($validated['description']) : null,
            'color'       => $validated['color'] ?: $folder->color,
            'icon'        => !empty($validated['icon']) ? trim($validated['icon']) : $folder->icon,
        ]);

        if ($request->expectsJson()) {
            return response()->json(['success' => true, 'folder' => $folder->fresh()]);
        }

        return back()->with('success', "Carpeta «{$folder->name}» actualizada correctamente.");
    }

    public function destroy(Request $request, Team $team, MicrositeFolder $folder)
    {
        $this->authorizeMicrositesAccess($team);

        if ($folder->team_id !== $team->id) {
            abort(404);
        }

        $name = $folder->name;
        $folder->delete();

        if ($request->expectsJson()) {
            return response()->json(['success' => true]);
        }

        return back()->with('success', "Carpeta «{$name}» eliminada. Los micrositios se han conservado sin carpeta.");
    }

    /**
     * Guarda el orden personalizado de las carpetas temáticas dentro del equipo.
     */
    public function reorder(Request $request, Team $team)
    {
        $this->authorizeMicrositesAccess($team);

        $validated = $request->validate([
            'ordered_ids'   => 'required|array|min:1',
            'ordered_ids.*' => 'integer',
        ]);

        $orderedIds = array_values(array_unique(array_map('intval', $validated['ordered_ids'])));

        \Illuminate\Support\Facades\DB::transaction(function () use ($team, $orderedIds) {
            foreach ($orderedIds as $index => $id) {
                MicrositeFolder::where('team_id', $team->id)
                    ->where('id', $id)
                    ->update(['sort_order' => $index + 1]);
            }
        });

        return response()->json([
            'success' => true,
            'message' => 'Orden de carpetas guardado.',
        ]);
    }
}
