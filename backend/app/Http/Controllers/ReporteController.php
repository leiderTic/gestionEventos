<?php

namespace App\Http\Controllers;

use App\Services\ReporteComercial;
use Illuminate\Http\Request;

/** Reportes de seguimiento para Jefe y Administrador (permiso reportes.ver). */
class ReporteController extends Controller
{
    /** Desempeño comercial por técnico en una gestión (año de la fecha del evento). */
    public function comercial(Request $request)
    {
        $filtros = $request->validate([
            'gestion' => 'nullable|integer|min:2000|max:2100',
            'tecnico_id' => 'nullable|integer|exists:users,id',
            'evento_id' => 'nullable|integer|exists:eventos,id',
        ]);

        return response()->json((new ReporteComercial(
            $filtros['gestion'] ?? null,
            $filtros['tecnico_id'] ?? null,
            $filtros['evento_id'] ?? null,
        ))->generar());
    }
}
