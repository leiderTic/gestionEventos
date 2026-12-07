<?php

namespace App\Http\Controllers;

use App\Models\Cargo;
use App\Models\User;
use Illuminate\Support\Facades\Auth;

class CargoController extends Controller
{
    /**
     * Catálogo de cargos institucionales.
     */
    public function index()
    {
        return response()->json(Cargo::where('activo', true)->orderBy('orden')->get(['id', 'codigo', 'nombre']));
    }

    /**
     * Firmantes vigentes de las notas (titulares de cada cargo de firma y el usuario actual como remitente)
     * y los canales oficiales de coordinación que citan las notas.
     */
    public function firmantes()
    {
        $persona = fn(?User $u) => $u ? [
            'nombre' => $u->name,
            'cargo' => $u->cargo ? mb_strtoupper($u->cargo->nombre) : '',
            'correo' => $u->email,
            'telefono' => $u->telefono,
            'iniciales' => $u->iniciales(),
        ] : null;

        return response()->json([
            'jefe_unidad' => $persona(Cargo::titular(Cargo::JEFE_UNIDAD)),
            'encargado_comercializacion' => $persona(Cargo::titular(Cargo::ENCARGADO_COMERCIALIZACION)),
            'jefe_uaf' => $persona(Cargo::titular(Cargo::JEFE_UAF)),
            'remitente' => $persona(Auth::user()->load('cargo')),
            'canales_oficiales' => User::canalesOficiales(),
        ]);
    }
}
