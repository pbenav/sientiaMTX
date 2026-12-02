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

        $folder = MicrositeFolder::create([
            'team_id'     => $team->id,
            'user_id'     => auth()->id(),
            'name'        => trim($validated['name']),
            'slug'        => $this->uniqueSlug($team, $validated['name']),
            'description' => !empty($validated['description']) ? trim($validated['description']) : null,
            'color'       => $validated['color'] ?: '#ec4899',
            'icon'        => !empty($validated['icon']) ? trim($validated['icon']) : '📁',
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

        $folder->update([
            'name'        => trim($validated['name']),
            'slug'        => $this->uniqueSlug($team, $validated['name'], $folder->id),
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
}
