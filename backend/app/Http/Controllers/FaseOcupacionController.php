<?php

namespace App\Http\Controllers;

use App\Models\FaseOcupacion;

class FaseOcupacionController extends Controller
{
    /** Catálogo de fases de ocupación (premontaje, montaje, desmontaje, postmontaje) en su orden. */
    public function index()
    {
        return response()->json(FaseOcupacion::activas()->get(['id', 'codigo', 'nombre', 'orden', 'respecto_evento', 'obligatoria']));
    }
}
