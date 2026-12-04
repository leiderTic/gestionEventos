<?php

namespace App\Http\Controllers;

use App\Models\TipoInteraccionComercial;

class TipoInteraccionComercialController extends Controller
{
    public function index()
    {
        return response()->json(TipoInteraccionComercial::orderBy('id')->get());
    }
}
