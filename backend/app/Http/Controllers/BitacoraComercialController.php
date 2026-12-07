<?php

namespace App\Http\Controllers;

use App\Models\BitacoraComercial;
use App\Models\Cotizacion;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class BitacoraComercialController extends Controller
{
    /** Autor con su área y rol para identificar quién registró cada interacción. */
    private const RELACIONES = ['tipoInteraccion', 'user:id,name,area_id', 'user.area:id,codigo,nombre', 'user.roles:id,name'];

    /**
     * Listado cronológico de interacciones comerciales por cotización.
     */
    public function index($cotizacionId)
    {
        $seguimientos = BitacoraComercial::with(self::RELACIONES)
            ->where('cotizacion_id', $cotizacionId)
            ->orderBy('fecha', 'desc')
            ->get();

        return response()->json($seguimientos);
    }

    /**
     * Registrar una nueva interacción en la Bitácora Comercial.
     */
    public function store(Request $request, $cotizacionId)
    {
        $cotizacion = Cotizacion::visiblePara(Auth::user())->find($cotizacionId);
        if (!$cotizacion) {
            abort(Cotizacion::whereKey($cotizacionId)->exists() ? 403 : 404, 'No tiene acceso a esta cotización.');
        }

        $validated = $request->validate([
            'tipo_interaccion_id' => 'required|exists:tipo_interacciones_comerciales,id',
            'fecha' => 'required|date',
            'descripcion' => 'required|string',
        ]);

        $registro = BitacoraComercial::create([
            'cotizacion_id' => $cotizacion->id,
            'user_id' => Auth::id() ?? $cotizacion->user_id,
            'tipo_interaccion_id' => $validated['tipo_interaccion_id'],
            'fecha' => \Carbon\Carbon::parse($validated['fecha']),
            'descripcion' => trim($validated['descripcion']),
        ]);

        return response()->json($registro->load(self::RELACIONES), 201);
    }
}
