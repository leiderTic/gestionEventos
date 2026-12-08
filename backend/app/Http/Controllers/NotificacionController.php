<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use App\Models\Cotizacion;
use App\Models\Estado;
use App\Models\EstadoPago;
use App\Models\Pago;
use Carbon\Carbon;

class NotificacionController extends Controller
{
    /**
     * Obtener listado de tareas y solicitudes pendientes de aprobacion en tiempo real.
     * Arquitectura: State-driven Inbox (Bandeja basada en estados del workflow).
     * Alta cohesion: Consolida en una sola respuesta las tareas segun el rol del usuario.
     */
    public function pendientes(Request $request)
    {
        $user = Auth::user();
        if (!$user) {
            return response()->json(["total" => 0, "notificaciones" => []]);
        }

        $notificaciones = [];

        $esAdmin = $user->hasRole("Administrador") || $user->can("cotizaciones.ver_todas");
        $esUaf = $esAdmin || $user->hasRole("Tecnico UAF") || $user->can("uaf.ver_con_boucher");
        $esLegal = $esAdmin || $user->hasRole("Tecnico Legal") || $user->can("legal.ver_pagadas");
        $esComercial = $esAdmin || $user->hasRole("Tecnico Comercial") || $user->can("cotizaciones.ver_propias");

        // 1. Tareas de Tesoreria / UAF: Pagos por verificar y confirmacion de anticipos (Paso 2)
        if ($esUaf) {
            $pagosPendientes = Pago::with(["banco", "cotizacion.clientes"])
                ->where("estado_id", EstadoPago::id(EstadoPago::PENDIENTE))
                ->orderBy("created_at", "desc")
                ->get();

            foreach ($pagosPendientes as $pago) {
                $cotizacion = $pago->cotizacion;
                $nombreCliente = "Cliente no especificado";
                if ($cotizacion && $cotizacion->clientes && $cotizacion->clientes->count() > 0) {
                    $c = $cotizacion->clientes->first();
                    $nombreCliente = $c->nombre;
                }

                $fechaDisplay = "";
                if ($pago->fecha_deposito) {
                    try {
                        $fechaDisplay = Carbon::parse($pago->fecha_deposito)->format("d/m/Y");
                    } catch (\Exception $e) {
                        $fechaDisplay = (string) $pago->fecha_deposito;
                    }
                } elseif ($pago->created_at) {
                    $fechaDisplay = $pago->created_at->format("d/m/Y");
                }

                $notificaciones[] = [
                    "id" => "pago-" . $pago->id,
                    "tipo" => "uaf_pago",
                    "categoria" => "Tesorería y Finanzas (UAF)",
                    "titulo" => "Validar comprobante de pago",
                    "subtitulo" => ($cotizacion ? $cotizacion->codigo : "Cotización") . " · " . $nombreCliente,
                    "monto" => (float) $pago->monto_pagado,
                    "fecha" => $fechaDisplay,
                    "cotizacion_id" => $cotizacion ? $cotizacion->id : null,
                    "icono" => "pi pi-receipt",
                    "color" => "text-amber-500",
                    "urgencia" => "alta"
                ];
            }
        }

        // 2. Tareas de Asesoría Jurídica: expedientes en Revisión legal sin Contrato Administrativo de Arrendamiento
        if ($esLegal) {
            $enRevision = Cotizacion::with(["clientes"])
                ->enEstado(Estado::REVISION_LEGAL)
                ->whereDoesntHave("documentos", fn($q) => $q->where("codigo_tipo", RevisionLegalController::CONTRATO)->whereColumn("cotizacion_documentos.estado_id", "cotizaciones.estado_id"))
                ->orderBy("updated_at", "desc")
                ->get();

            foreach ($enRevision as $cot) {
                $notificaciones[] = [
                    "id" => "legal-" . $cot->id,
                    "tipo" => "legal_contrato",
                    "categoria" => "Asesoría Jurídica",
                    "titulo" => "Revisar informe y subir contrato",
                    "subtitulo" => $cot->codigo . " · " . ($cot->clientes->first()->nombre ?? "Cliente"),
                    "monto" => (float) $cot->monto_total,
                    "fecha" => $cot->updated_at ? $cot->updated_at->format("d/m/Y") : "",
                    "cotizacion_id" => $cot->id,
                    "icono" => "pi pi-shield",
                    "color" => "text-blue-500",
                    "urgencia" => "alta"
                ];
            }
        }

        // 3. Tareas Comerciales: Cotizaciones pendientes en Paso 1 (si no es admin ni uaf para no saturar)
        if ($esComercial && !$esAdmin && !$esUaf && !$esLegal) {
            $misCotizacionesPaso1 = Cotizacion::with(["clientes"])
                ->where("user_id", $user->id)
                ->enEstado(Estado::COTIZACION)
                ->where("vencido", false)
                ->orderBy("created_at", "desc")
                ->take(5)
                ->get();

            foreach ($misCotizacionesPaso1 as $cot) {
                $nombreCliente = $cot->clientes->first()->nombre ?? "Cliente";
                $fechaDisplay = $cot->created_at ? $cot->created_at->format("d/m/Y") : "";

                $notificaciones[] = [
                    "id" => "comercial-" . $cot->id,
                    "tipo" => "comercial_propuesta",
                    "categoria" => "Área Comercial",
                    "titulo" => "Cotización en elaboración",
                    "subtitulo" => $cot->codigo . " · " . $nombreCliente,
                    "monto" => (float) $cot->monto_total,
                    "fecha" => $fechaDisplay,
                    "cotizacion_id" => $cot->id,
                    "icono" => "pi pi-file-edit",
                    "color" => "text-blue-500",
                    "urgencia" => "normal"
                ];
            }
        }

        return response()->json([
            "total" => count($notificaciones),
            "notificaciones" => $notificaciones
        ]);
    }
}
