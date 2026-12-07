<?php

namespace App\Http\Controllers;

use App\Models\ResultadoHabilitacion;

class ResultadoHabilitacionController extends Controller
{
    /**
     * Catálogo de resultados de la Verificación de Habilitación (con sus reglas).
     */
    public function index()
    {
        return response()->json(ResultadoHabilitacion::activos());
    }
}
