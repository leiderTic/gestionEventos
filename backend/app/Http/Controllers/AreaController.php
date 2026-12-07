<?php

namespace App\Http\Controllers;

use App\Models\Area;

class AreaController extends Controller
{
    /**
     * Catálogo de áreas institucionales activas.
     */
    public function index()
    {
        return response()->json(Area::where('activo', true)->orderBy('id')->get(['id', 'codigo', 'nombre']));
    }
}
