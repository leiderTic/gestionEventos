<?php

namespace App\Http\Controllers;

use App\Models\Cotizacion;
use App\Models\DocumentoUafCotizacion;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Storage;

class DocumentoUafController extends Controller
{
    /**
     * Subir o reemplazar documento financiero UAF (C31 o FACTURA) en PDF.
     */
    public function subirDocumento(Request $request, $cotizacionId)
    {
        $cotizacion = Cotizacion::visiblePara(Auth::user())->find($cotizacionId);
        if (!$cotizacion) {
            abort(Cotizacion::whereKey($cotizacionId)->exists() ? 403 : 404, 'No tiene acceso a esta cotización.');
        }

        if ($cotizacion->paso < 2) {
            return response()->json([
                'message' => 'El expediente aún no fue enviado a UAF para carga de C31 y Factura.',
            ], 422);
        }

        if ($cotizacion->paso >= 3) {
            return response()->json([
                'message' => 'El expediente ya fue devuelto a Comercial y los documentos UAF están bloqueados.',
            ], 422);
        }

        $validated = $request->validate([
            'tipo_documento' => 'required|in:C31,FACTURA',
            'numero_documento' => 'nullable|string|max:80',
            'archivo' => 'required|file|mimes:pdf|max:10240',
        ]);

        $tipo = $validated['tipo_documento'];
        $existente = DocumentoUafCotizacion::where('cotizacion_id', $cotizacion->id)
            ->where('tipo_documento', $tipo)
            ->first();

        if ($existente && $existente->user_id && (int) $existente->user_id !== (int) Auth::id()) {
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
                'tipo_documento' => $tipo,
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
            'message' => $tipo === 'C31' ? 'Comprobante C31 cargado correctamente.' : 'Factura cargada correctamente.',
            'documento' => $doc->load('user:id,name'),
        ], 201);
    }

    /**
     * Verificar que bouchers, C31 y Factura estén listos y devolver el expediente a Comercial (Paso 3).
     */
    public function devolverAComercial($cotizacionId)
    {
        $cotizacion = Cotizacion::with(['pagos', 'documentosUaf'])->findOrFail($cotizacionId);

        if ($cotizacion->paso < 2) {
            return response()->json([
                'message' => 'El expediente aún no se encuentra en verificación de UAF.',
            ], 422);
        }

        if ($cotizacion->paso >= 3) {
            return response()->json([
                'message' => 'El expediente ya fue devuelto al Área Comercial.',
                'paso' => $cotizacion->paso,
            ]);
        }

        $bouchersPendientes = $cotizacion->pagos->where('estado', '!=', 'verificado');
        if ($bouchersPendientes->isNotEmpty()) {
            return response()->json([
                'message' => 'Debe validar todos los bouchers registrados antes de devolver el expediente a Comercial.',
            ], 422);
        }

        $tieneC31 = $cotizacion->documentosUaf->where('tipo_documento', 'C31')->isNotEmpty();
        $tieneFactura = $cotizacion->documentosUaf->where('tipo_documento', 'FACTURA')->isNotEmpty();

        if (!$tieneC31 || !$tieneFactura) {
            return response()->json([
                'message' => 'Debe subir tanto el C31 como la Factura en PDF antes de devolver el expediente a Comercial.',
            ], 422);
        }

        $cotizacion->paso = 3;
        $cotizacion->save();

        return response()->json([
            'message' => 'C31 y Factura registrados. Expediente devuelto al Área Comercial para continuar con la Reunión Operativa.',
            'paso' => $cotizacion->paso,
        ]);
    }
}
