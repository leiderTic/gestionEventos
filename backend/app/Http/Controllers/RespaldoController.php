<?php

namespace App\Http\Controllers;

use App\Models\Cotizacion;
use App\Models\Estado;
use App\Models\Respaldo;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class RespaldoController extends Controller
{
    /**
     * Subir un archivo de respaldo para la cotización.
     */
    public function store(Request $request, $cotizacionId)
    {
        $cotizacion = Cotizacion::visiblePara(Auth::user())->findOrFail($cotizacionId);

        if (!$cotizacion->puedeModificarPaso1(Auth::user())) {
            return response()->json([
                'message' => $cotizacion->alcanzo(Estado::VERIFICACION_UAF)
                    ? 'Los documentos del Paso 1 están bloqueados porque el expediente ya fue enviado al siguiente paso.'
                    : 'Solo el ejecutivo que creó la cotización puede registrar o modificar estos documentos.',
            ], $cotizacion->alcanzo(Estado::VERIFICACION_UAF) ? 422 : 403);
        }

        $request->validate([
            'archivo' => 'required|file|mimes:pdf,jpeg,png,jpg|max:5120',
            'id_tipo_respaldo' => 'required|exists:tipo_respaldos,id',
        ]);

        $path = $request->file('archivo')->store("expedientes/{$cotizacion->id}/respaldos", 'public');

        $respaldo = Respaldo::create([
            'archivo_path' => $path,
            'id_tipo_respaldo' => $request->id_tipo_respaldo,
            'cotizacion_id' => $cotizacion->id,
        ]);

        return response()->json([
            'message' => 'Archivo de respaldo subido correctamente.',
            'respaldo' => $respaldo
        ], 201);
    }

    /**
     * Listar todos los respaldos de una cotización.
     */
    public function index($cotizacionId)
    {
        $cotizacion = Cotizacion::with(['respaldos.tipoRespaldo'])->findOrFail($cotizacionId);
        return response()->json($cotizacion->respaldos);
    }
}
