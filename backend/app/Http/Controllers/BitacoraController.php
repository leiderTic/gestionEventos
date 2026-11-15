<?php

namespace App\Http\Controllers;

use App\Models\Bitacora;
use App\Models\SesionUsuario;
use Illuminate\Http\Request;

class BitacoraController extends Controller
{
    public function index(Request $request)
    {
        $query = Bitacora::with(['user:id,name,username,email', 'sesion']);

        if ($request->filled('tabla')) {
            $query->where('tabla', $request->tabla);
        }

        if ($request->filled('registro_id')) {
            $query->where('registro_id', $request->registro_id);
        }

        if ($request->filled('accion')) {
            $query->where('accion', strtoupper($request->accion));
        }

        if ($request->filled('user_id')) {
            $query->where('user_id', $request->user_id);
        }

        if ($request->filled('fecha_desde')) {
            $query->whereDate('created_at', '>=', $request->fecha_desde);
        }

        if ($request->filled('fecha_hasta')) {
            $query->whereDate('created_at', '<=', $request->fecha_hasta);
        }

        $perPage = $request->input('per_page', 25);
        $bitacoras = $query->orderBy('id', 'desc')->paginate($perPage);

        return response()->json($bitacoras);
    }

    public function sesiones(Request $request)
    {
        $query = SesionUsuario::with('user:id,name,username,email');

        if ($request->filled('user_id')) {
            $query->where('user_id', $request->user_id);
        }

        if ($request->has('activa')) {
            $query->where('activa', filter_var($request->activa, FILTER_VALIDATE_BOOLEAN));
        }

        $perPage = $request->input('per_page', 25);
        $sesiones = $query->orderBy('id', 'desc')->paginate($perPage);

        return response()->json($sesiones);
    }
}
