<?php

namespace App\Http\Controllers;

use App\Models\Cotizacion;
use App\Models\Estado;
use App\Models\DocumentoUafCotizacion;
use App\Models\EstadoPago;
use App\Models\TipoDocumentoUaf;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Storage;

class DocumentoUafController extends Controller
{
    /**
     * Subir o reemplazar un documento financiero UAF (tipo del catálogo `tipos_documento_uaf`) en PDF.
     */
    public function subirDocumento(Request $request, $cotizacionId)
    {
        $cotizacion = Cotizacion::visiblePara(Auth::user())->find($cotizacionId);
        if (!$cotizacion) {
            abort(Cotizacion::whereKey($cotizacionId)->exists() ? 403 : 404, 'No tiene acceso a esta cotización.');
        }

        // Cada revisión de UAF (Verificación UAF, Liquidación) carga su propio C31 y Factura
        if (!$cotizacion->revisionUafActual()) {
            return response()->json([
                'message' => 'El expediente no está en revisión de UAF: sus documentos UAF no pueden cargarse ni reemplazarse.',
            ], 422);
        }

        $validated = $request->validate([
            'tipo_documento' => 'required|string|exists:tipos_documento_uaf,codigo',
            'numero_documento' => 'nullable|string|max:80',
            'archivo' => 'required|file|mimes:pdf|max:10240',
        ]);

        $tipo = TipoDocumentoUaf::where('codigo', $validated['tipo_documento'])->where('activo', true)->first();
        if (!$tipo) {
            return response()->json(['message' => 'El tipo de documento UAF no está habilitado.'], 422);
        }
        $existente = DocumentoUafCotizacion::where('cotizacion_id', $cotizacion->id)
            ->where('tipo_documento_uaf_id', $tipo->id)
            ->where('estado_id', $cotizacion->estado_id)
            ->first();

        // Sin propietario registrado nadie puede reemplazarlo; solo quien lo cargó.
        if ($existente && (int) $existente->user_id !== (int) Auth::id()) {
            return response()->json([
                'message' => 'Otro usuario subió este documento. Solo el usuario que lo cargó puede modificarlo.',
            ], 403);
        }

        if ($existente && $existente->archivo_path && Storage::disk('public')->exists($existente->archivo_path)) {
            Storage::disk('public')->delete($existente->archivo_path);
        }

        $file = $request->file('archivo');
        $path = $file->store("expedientes/{$cotizacion->id}/uaf", 'public');

        $doc = DocumentoUafCotizacion::updateOrCreate(
            [
                'cotizacion_id' => $cotizacion->id,
                'tipo_documento_uaf_id' => $tipo->id,
                'estado_id' => $cotizacion->estado_id,
            ],
            [
                'numero_documento' => isset($validated['numero_documento']) ? trim($validated['numero_documento']) : null,
                'archivo_path' => $path,
                'nombre_archivo_original' => $file->getClientOriginalName(),
                'estado' => 'CARGADO',
                'user_id' => Auth::id(),
            ]
        );

        return response()->json([
            'message' => "{$tipo->nombre}: documento cargado correctamente.",
            'documento' => $doc->load(['tipoDocumento', 'user:id,name']),
        ], 201);
    }

    /**
     * Verificar que los bouchers estén revisados y los documentos UAF obligatorios cargados, y devolver el expediente a Comercial.
     */
    public function devolverAComercial($cotizacionId)
    {
        $cotizacion = Cotizacion::with(['pagos', 'documentosUaf'])->findOrFail($cotizacionId);

        $revision = $cotizacion->revisionUafActual();
        if (!$revision) {
            return response()->json([
                'message' => 'El expediente no se encuentra en revisión de UAF.',
            ], 422);
        }

        // Los rechazados se conservan como historial: solo bloquean los que UAF aún no revisó
        $bouchersPendientes = $cotizacion->pagos->filter(fn($p) => $p->estaEn(EstadoPago::PENDIENTE));
        if ($bouchersPendientes->isNotEmpty()) {
            return response()->json([
                'message' => 'Debe validar todos los bouchers registrados antes de devolver el expediente a Comercial.',
            ], 422);
        }

        // Los documentos de esta revisión (los de una revisión anterior ya son historial)
        $cargados = $cotizacion->documentosUaf->where('estado_id', $cotizacion->estado_id)->pluck('tipo_documento_uaf_id');
        $faltantes = TipoDocumentoUaf::activos()
            ->where('obligatorio', true)
            ->reject(fn($t) => $cargados->contains($t->id));

        if ($faltantes->isNotEmpty()) {
            return response()->json([
                'message' => 'Debe subir en PDF: ' . $faltantes->pluck('nombre')->join(', ', ' y ') . ' antes de devolver el expediente a Comercial.',
            ], 422);
        }

        $cotizacion->cambiarEstado($revision['devuelve_a'], Auth::user(), 'Devuelto a Comercial con los documentos UAF');

        return response()->json([
            'message' => 'Documentos UAF registrados. Expediente devuelto al Área Comercial (' . Estado::porCodigo($revision['devuelve_a'])->nombre . ').',
            'estado' => $cotizacion->estado,
        ]);
    }
}
