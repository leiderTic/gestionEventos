<?php

namespace App\Http\Controllers;

use App\Models\Estado;

class EstadoController extends Controller
{
    /**
     * Catálogo de estados del expediente (ordenado, con su área responsable).
     */
    public function index()
    {
        return response()->json(Estado::where('activo', true)->orderBy('orden')->get());
    }
}
