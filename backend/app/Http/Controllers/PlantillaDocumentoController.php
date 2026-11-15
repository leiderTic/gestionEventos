<?php

namespace App\Http\Controllers;

use App\Models\PlantillaDocumento;
use Illuminate\Http\Request;

class PlantillaDocumentoController extends Controller
{
    /**
     * Listado de todas las plantillas base de documentos con conteo de documentos oficiales emitidos.
     */
    public function index()
    {
        $plantillas = PlantillaDocumento::withCount('documentos')
            ->orderBy('id', 'asc')
            ->get();

        return response()->json($plantillas);
    }

    /**
     * Muestra una plantilla específica.
     */
    public function show(string $id)
    {
        $plantilla = PlantillaDocumento::withCount('documentos')->findOrFail($id);
        return response()->json($plantilla);
    }

    /**
     * Actualiza una plantilla base de documento existente.
     */
    public function update(Request $request, string $id)
    {
        $plantilla = PlantillaDocumento::findOrFail($id);

        $validated = $request->validate([
            'titulo' => 'required|string|max:255',
            'prefijo_cite' => 'required|string|max:255',
            'activo' => 'boolean',
            'parametros_default' => 'nullable|array',
            'contenido_estatico' => 'nullable|array',
        ]);

        $plantilla->update($validated);

        return response()->json([
            'message' => 'Plantilla de documento actualizada exitosamente.',
            'plantilla' => $plantilla->fresh()->loadCount('documentos'),
        ]);
    }

    /**
     * Crea una nueva plantilla de documento.
     */
    public function store(Request $request)
    {
        $validated = $request->validate([
            'codigo' => 'required|string|max:100|unique:plantillas_documentos,codigo',
            'titulo' => 'required|string|max:255',
            'prefijo_cite' => 'required|string|max:255',
            'activo' => 'boolean',
            'parametros_default' => 'nullable|array',
            'contenido_estatico' => 'nullable|array',
        ]);

        $plantilla = PlantillaDocumento::create($validated);

        return response()->json([
            'message' => 'Plantilla de documento creada exitosamente.',
            'plantilla' => $plantilla->loadCount('documentos'),
        ], 201);
    }

    /**
     * Elimina una plantilla de documento (solo si no tiene documentos emitidos).
     */
    public function destroy(string $id)
    {
        $plantilla = PlantillaDocumento::withCount('documentos')->findOrFail($id);

        if ($plantilla->documentos_count > 0) {
            return response()->json([
                'message' => "No es posible eliminar la plantilla porque ya cuenta con {$plantilla->documentos_count} documento(s) oficial(es) emitido(s). Puede desactivarla en su lugar.",
            ], 422);
        }

        $plantilla->delete();

        return response()->json([
            'message' => 'Plantilla de documento eliminada exitosamente.',
        ]);
    }
}
