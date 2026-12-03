<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use App\Models\Cotizacion;
use App\Models\Reserva;
use App\Models\Acta;
use App\Models\Reunion;
use App\Models\Respaldo;
use App\Models\Pago;
use App\Models\User;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Carbon\Carbon;
use Barryvdh\DomPDF\Facade\Pdf;

class ReservaController extends Controller
{
    /**
     * Crear o confirmar la reserva de una cotización (Paso 2).
     */
    public function confirmarReserva(Request $request, $cotizacionId)
    {
        $cotizacion = Cotizacion::with(['documentos', 'servicios', 'verificacionHabilitacion'])->findOrFail($cotizacionId);

        // Validar que los documentos base hayan sido adjuntados
        if (empty($cotizacion->solicitud_arrendamiento_path)) {
            return response()->json([
                'message' => 'Requisito pendiente: Debe adjuntar la Solicitud de Arrendamiento (documento base) antes de confirmar la reserva.'
            ], 422);
        }

        if (empty($cotizacion->verificacion_habilitacion_path)) {
            return response()->json([
                'message' => 'Requisito pendiente: Debe adjuntar la Verificación de Habilitación (documento base) antes de confirmar la reserva.'
            ], 422);
        }

        // Bloquear avance a Reserva si la verificación registrada resultó INHABILITADO u OBSERVADO
        if ($cotizacion->verificacionHabilitacion && in_array($cotizacion->verificacionHabilitacion->resultado, ['INHABILITADO', 'OBSERVADO'], true)) {
            return response()->json([
                'message' => "No es posible confirmar la reserva: la Verificación de Habilitación tiene resultado {$cotizacion->verificacionHabilitacion->resultado}. Debe regularizarla y obtener estado HABILITADO."
            ], 422);
        }

        $docArrendamiento = $cotizacion->documentos->firstWhere('codigo_tipo', 'RESPUESTA_ARRENDAMIENTO');
        $docServicios = $cotizacion->documentos->firstWhere('codigo_tipo', 'RESPUESTA_SERVICIOS_ADICIONALES');

        if (!$docArrendamiento || empty($docArrendamiento->pdf_firmado_path)) {
            return response()->json([
                'message' => 'Requisito pendiente: Debe generar y subir el PDF firmado de la Respuesta a Solicitud de Arrendamiento antes de confirmar la reserva.'
            ], 422);
        }

        // Solo exigir el documento de Servicios Adicionales si la cotización tiene servicios registrados
        $tieneServicios = $cotizacion->servicios && $cotizacion->servicios->isNotEmpty();
        if ($tieneServicios && (!$docServicios || empty($docServicios->pdf_firmado_path))) {
            return response()->json([
                'message' => 'Requisito pendiente: Debe generar y subir el PDF firmado de la Respuesta a Solicitud de Servicios Adicionales antes de confirmar la reserva.'
            ], 422);
        }

        $pagoAnticipoExistente = $cotizacion->pagos()->where('tipo_pago', 'ANTICIPO')->first() ?? $cotizacion->pagos()->first();
        $pagoGarantiaExistente = $cotizacion->pagos()->where('tipo_pago', 'GARANTIA')->first();
        $respaldoExistente = Respaldo::where('cotizacion_id', $cotizacion->id)->first();
        $reunionExistente = Reunion::where('cotizacion_id', $cotizacion->id)->first();

        // Validación atómica previa si se envían los datos del modal (nuevo o edición en Paso 1)
        if ($request->hasFile('boucher') || $request->filled('nro_comprobante')) {
            $request->validate([
                'monto_pagado' => 'required|numeric|min:0.01',
                'fecha_deposito' => 'required|date',
                'nro_comprobante' => 'required|string',
                'banco_id' => 'required|exists:bancos,id',
                'boucher' => ($pagoAnticipoExistente ? 'nullable' : 'required') . '|file|mimes:jpeg,png,jpg|max:4096',
                'tipo_respaldo_id' => 'required|exists:tipo_respaldos,id',
                'archivo_respaldo' => ($respaldoExistente ? 'nullable' : 'required') . '|file|mimes:pdf,jpg,jpeg,png|max:5120',
                'reunion_fecha' => 'required|date',
                'modalidad_id' => 'required|exists:modalidades,id',
                'archivo_acta' => 'nullable|file|mimes:pdf,jpg,jpeg,png|max:5120',
            ]);

            $montoTotal = (float) ($cotizacion->monto_total ?? 0);
            if ($montoTotal > 0) {
                $minimo = round($montoTotal * 0.20, 2);
                $maximo = round($montoTotal, 2);
                $ingresado = round((float) $request->monto_pagado, 2);
                if ($ingresado + 0.01 < $minimo || $ingresado - 0.01 > $maximo) {
                    return response()->json([
                        'message' => "El monto del anticipo debe estar entre el 20% (Bs " . number_format($minimo, 2, '.', ',') . ") y el 100% (Bs " . number_format($maximo, 2, '.', ',') . ")."
                    ], 422);
                }
            }

            $duplicadoAnticipo = Pago::where('nro_comprobante', $request->nro_comprobante)
                ->where('banco_id', $request->banco_id)
                ->when($pagoAnticipoExistente, fn($q) => $q->where('id', '!=', $pagoAnticipoExistente->id))
                ->exists();
            if ($duplicadoAnticipo) {
                return response()->json([
                    'message' => 'Ya existe un pago registrado con ese número de comprobante para este banco.'
                ], 422);
            }
        }

        if ($request->boolean('incluir_garantia') || $request->hasFile('garantia_boucher')) {
            $request->validate([
                'garantia_monto' => 'required|numeric|min:0.01',
                'garantia_fecha' => 'required|date',
                'garantia_comprobante' => 'required|string',
                'garantia_banco_id' => 'required|exists:bancos,id',
                'garantia_boucher' => ($pagoGarantiaExistente ? 'nullable' : 'required') . '|file|mimes:jpeg,png,jpg|max:4096',
            ]);

            $duplicadoGarantia = Pago::where('nro_comprobante', $request->garantia_comprobante)
                ->where('banco_id', $request->garantia_banco_id)
                ->when($pagoGarantiaExistente, fn($q) => $q->where('id', '!=', $pagoGarantiaExistente->id))
                ->exists();
            if ($duplicadoGarantia) {
                return response()->json([
                    'message' => 'Ya existe un pago registrado con ese número de comprobante de garantía para este banco.'
                ], 422);
            }
        }

        return DB::transaction(function () use ($request, $cotizacion, $pagoAnticipoExistente, $pagoGarantiaExistente, $respaldoExistente, $reunionExistente) {
            // 1. Registrar o actualizar Anticipo
            if ($request->hasFile('boucher') || $request->filled('nro_comprobante')) {
                $boucherPath = $request->hasFile('boucher')
                    ? $request->file('boucher')->store("expedientes/{$cotizacion->id}/pagos", 'public')
                    : $pagoAnticipoExistente?->boucher_path;

                if ($pagoAnticipoExistente) {
                    $pagoAnticipoExistente->update([
                        'monto_pagado' => $request->monto_pagado,
                        'fecha_deposito' => $request->fecha_deposito,
                        'nro_comprobante' => $request->nro_comprobante,
                        'boucher_path' => $boucherPath,
                        'banco_id' => $request->banco_id,
                    ]);
                } else {
                    $pagoAnticipo = Pago::create([
                        'monto_pagado' => $request->monto_pagado,
                        'fecha_deposito' => $request->fecha_deposito,
                        'nro_comprobante' => $request->nro_comprobante,
                        'boucher_path' => $boucherPath,
                        'banco_id' => $request->banco_id,
                        'estado' => 'pendiente',
                        'tipo_pago' => 'ANTICIPO',
                    ]);
                    $cotizacion->pagos()->attach($pagoAnticipo->id);
                }
            }

            // 2. Registrar o actualizar Garantía opcional
            if ($request->boolean('incluir_garantia') || $request->hasFile('garantia_boucher')) {
                $garPath = $request->hasFile('garantia_boucher')
                    ? $request->file('garantia_boucher')->store("expedientes/{$cotizacion->id}/pagos", 'public')
                    : $pagoGarantiaExistente?->boucher_path;

                if ($pagoGarantiaExistente) {
                    $pagoGarantiaExistente->update([
                        'monto_pagado' => $request->garantia_monto,
                        'fecha_deposito' => $request->garantia_fecha,
                        'nro_comprobante' => $request->garantia_comprobante,
                        'boucher_path' => $garPath,
                        'banco_id' => $request->garantia_banco_id,
                    ]);
                } else {
                    $pagoGarantia = Pago::create([
                        'monto_pagado' => $request->garantia_monto,
                        'fecha_deposito' => $request->garantia_fecha,
                        'nro_comprobante' => $request->garantia_comprobante,
                        'boucher_path' => $garPath,
                        'banco_id' => $request->garantia_banco_id,
                        'estado' => 'pendiente',
                        'tipo_pago' => 'GARANTIA',
                    ]);
                    $cotizacion->pagos()->attach($pagoGarantia->id);
                }
            }

            // 3. Registrar o actualizar Respaldo
            if ($request->hasFile('archivo_respaldo') || ($respaldoExistente && $request->filled('tipo_respaldo_id'))) {
                $respPath = $request->hasFile('archivo_respaldo')
                    ? $request->file('archivo_respaldo')->store("expedientes/{$cotizacion->id}/respaldos", 'public')
                    : $respaldoExistente?->archivo_path;

                if ($respaldoExistente) {
                    $respaldoExistente->update([
                        'id_tipo_respaldo' => $request->tipo_respaldo_id,
                        'archivo_path' => $respPath,
                    ]);
                } else {
                    Respaldo::create([
                        'cotizacion_id' => $cotizacion->id,
                        'id_tipo_respaldo' => $request->tipo_respaldo_id,
                        'archivo_path' => $respPath,
                    ]);
                }
            }

            // 4. Registrar o actualizar Reunión Operativa + Acta PDF opcional
            if ($request->filled('reunion_fecha') && $request->filled('modalidad_id')) {
                $tieneActa = $request->hasFile('archivo_acta');
                if ($reunionExistente) {
                    $reunionExistente->update([
                        'fecha' => $request->reunion_fecha,
                        'hora' => $request->input('reunion_hora', '10:00'),
                        'modalidad_id' => $request->modalidad_id,
                        'observaciones' => $request->input('observaciones_reunion', ''),
                        'estado' => $tieneActa ? 'Realizada' : $reunionExistente->estado,
                    ]);
                    $reunion = $reunionExistente;
                } else {
                    $reunion = Reunion::create([
                        'cotizacion_id' => $cotizacion->id,
                        'user_id' => Auth::id() ?? $cotizacion->user_id,
                        'fecha' => $request->reunion_fecha,
                        'hora' => $request->input('reunion_hora', '10:00'),
                        'modalidad_id' => $request->modalidad_id,
                        'observaciones' => $request->input('observaciones_reunion', ''),
                        'estado' => $tieneActa ? 'Realizada' : 'Programada',
                    ]);
                }
                if ($tieneActa) {
                    $actaPath = $request->file('archivo_acta')->store("expedientes/{$cotizacion->id}/reuniones", 'public');
                    Acta::updateOrCreate(
                        ['reunion_id' => $reunion->id],
                        ['archivo_path' => $actaPath]
                    );
                }
            }
            $anioActual = date('Y');
            $userId = Auth::id() ?? $cotizacion->user_id;

            // Se captura la fecha de confirmación internamente con la fecha actual
            $fechaReserva = Carbon::now()->toDateString();

            // Si ya existe la reserva, la recuperamos; si no, generamos nuevo correlativo
            $reserva = Reserva::where('cotizacion_id', $cotizacion->id)->first();

            if (!$reserva) {
                $maxCorr = Reserva::whereYear('created_at', $anioActual)->max('correlativo');
                $siguienteCorr = $maxCorr ? $maxCorr + 1 : 1;
                $codigoReserva = 'RES-' . $anioActual . '-' . str_pad($siguienteCorr, 3, '0', STR_PAD_LEFT);

                $reserva = Reserva::create([
                    'cotizacion_id' => $cotizacion->id,
                    'codigo' => $codigoReserva,
                    'correlativo' => $siguienteCorr,
                    'fecha_reserva' => $fechaReserva,
                    'estado' => 'confirmada',
                    'user_id' => $userId,
                    'jefe_ucfchm' => $request->jefe_ucfchm ?? 'Sergio N. Rivera Céspedes',
                    'observaciones' => $request->observaciones ?? null,
                ]);
            } else {
                $reserva->update([
                    'estado' => 'confirmada',
                    'jefe_ucfchm' => $request->jefe_ucfchm ?? $reserva->jefe_ucfchm,
                    'observaciones' => $request->observaciones ?? $reserva->observaciones,
                ]);
            }

            // El expediente permanece en Paso 1 hasta que se genere la Nota Interna de Emisión de Factura y se complete la documentación legal
            return response()->json([
                'message' => 'Anticipo, respaldos y reunión registrados. Complete la documentación legal y genere la Nota Interna de Emisión de Factura para enviar a UAF.',
                'reserva' => $reserva->load('user')
            ], 201);
        });
    }

    /**
     * Confirmar y cerrar el Paso 1 enviando el expediente a UAF (Paso 2),
     * validando que todos los documentos requeridos, documentación legal,
     * reserva/bouchers y Nota Interna de Emisión de Factura estén completos.
     */
    public function finalizarPaso1($cotizacionId)
    {
        $cotizacion = Cotizacion::with([
            'verificacionHabilitacion',
            'documentos',
            'documentosLegales',
            'servicios',
            'pagos',
            'respaldos',
            'reserva',
        ])->findOrFail($cotizacionId);

        if ($cotizacion->paso >= 2) {
            return response()->json([
                'message' => 'El expediente ya fue enviado al siguiente paso.',
                'paso' => $cotizacion->paso,
            ]);
        }

        if (empty($cotizacion->solicitud_arrendamiento_path) || empty($cotizacion->verificacion_habilitacion_path)) {
            return response()->json([
                'message' => 'Debe adjuntar la Solicitud de Arrendamiento y la Verificación de Habilitación firmada.',
            ], 422);
        }

        if ($cotizacion->verificacionHabilitacion && $cotizacion->verificacionHabilitacion->resultado !== 'HABILITADO') {
            return response()->json([
                'message' => "La Verificación de Habilitación figura como {$cotizacion->verificacionHabilitacion->resultado}.",
            ], 422);
        }

        $docArrend = $cotizacion->documentos->firstWhere('codigo_tipo', 'RESPUESTA_ARRENDAMIENTO');
        if (!$docArrend || empty($docArrend->pdf_firmado_path)) {
            return response()->json([
                'message' => 'Falta generar y subir el PDF firmado de la Respuesta a Solicitud de Arrendamiento.',
            ], 422);
        }

        if ($cotizacion->servicios->count() > 0) {
            $docServ = $cotizacion->documentos->firstWhere('codigo_tipo', 'RESPUESTA_SERVICIOS_ADICIONALES');
            if (!$docServ || empty($docServ->pdf_firmado_path)) {
                return response()->json([
                    'message' => 'Falta generar y subir el PDF firmado de la Respuesta de Servicios Adicionales.',
                ], 422);
            }
        }

        // Validar Documentación Legal del Cliente usando la misma resolución de requisitos
        $legalesResp = app(DocumentoCotizacionController::class)->documentosLegales($cotizacionId)->getData(true);
        $requisitos = collect($legalesResp['requisitos'] ?? []);
        $subidos = collect($legalesResp['subidos'] ?? []);
        $faltantes = $requisitos->filter(function ($req) use ($subidos) {
            if (isset($req['obligatorio']) && !$req['obligatorio']) {
                return false;
            }
            return !$subidos->contains(function ($sub) use ($req) {
                if (!empty($req['id']) && !empty($sub['requisito_legal_id'])) {
                    return (int) $sub['requisito_legal_id'] === (int) $req['id'];
                }
                return ($sub['requisito_nombre'] ?? '') === ($req['descripcion'] ?? $req['nombre'] ?? '');
            });
        });

        if ($faltantes->isNotEmpty()) {
            return response()->json([
                'message' => "Falta subir {$faltantes->count()} documento(s) de la Documentación Legal del Cliente.",
            ], 422);
        }

        if (!$cotizacion->reserva || $cotizacion->pagos->isEmpty() || $cotizacion->respaldos->isEmpty()) {
            return response()->json([
                'message' => 'Debe registrar el Anticipo, Respaldo y Reunión Operativa antes de finalizar este paso.',
            ], 422);
        }

        // Para Emisión de Factura basta con que se haya generado (no es obligatorio subir firmado)
        $docFactura = $cotizacion->documentos->firstWhere('codigo_tipo', 'EMISION_FACTURA');
        if (!$docFactura) {
            return response()->json([
                'message' => 'Debe generar la Nota Interna de Emisión de Factura antes de enviar a UAF.',
            ], 422);
        }

        $cotizacion->paso = 2;
        $cotizacion->save();

        return response()->json([
            'message' => 'Paso completado con éxito. Expediente enviado para validación de bouchers en UAF.',
            'paso' => $cotizacion->paso,
        ]);
    }

    /**
     * Generar y emitir el PDF oficial de la Ficha de Reserva (Art. 40).
     */
    public function imprimirFichaReserva($id)
    {
        try {
            app()->setLocale('es');
            $cotModel = Cotizacion::with([
                'user',
                'evento',
                'clientes',
                'tarifas.espacio',
                'pagos.banco',
                'reserva.user'
            ])->findOrFail($id);

            // Si aún no tiene reserva creada, crearla automáticamente para la emisión del documento
            $reserva = $cotModel->reserva;
            if (!$reserva) {
                $anioActual = date('Y');
                $maxCorr = Reserva::whereYear('created_at', $anioActual)->max('correlativo');
                $siguienteCorr = $maxCorr ? $maxCorr + 1 : 1;
                $codigoReserva = 'RES-' . $anioActual . '-' . str_pad($siguienteCorr, 3, '0', STR_PAD_LEFT);

                $reserva = Reserva::create([
                    'cotizacion_id' => $cotModel->id,
                    'codigo' => $codigoReserva,
                    'correlativo' => $siguienteCorr,
                    'fecha_reserva' => Carbon::now()->toDateString(),
                    'estado' => 'confirmada',
                    'user_id' => Auth::id() ?? $cotModel->user_id,
                    'jefe_ucfchm' => 'Sergio N. Rivera Céspedes',
                ]);
            }

            // Clientes
            $clientePrincipal = $cotModel->clientes->firstWhere('tipo_cliente_id', 1) ?? $cotModel->clientes->first();
            $contactoInfo = $cotModel->clientes->firstWhere('tipo_cliente_id', 2) ?? $clientePrincipal;

            $telObj = ($contactoInfo && $contactoInfo->telefono) ? $contactoInfo : $clientePrincipal;
            $tel = $telObj->telefono ?? $telObj->telefono_fijo ?? '';
            if ($tel && !empty($telObj->telefono_codigo)) {
                $tel = '+' . $telObj->telefono_codigo . ' ' . $tel;
            }

            // Fechas del evento en formato DD-MM-YY
            $fIni = Carbon::parse($cotModel->fecha_ini)->format('d-m-y');
            $fFin = Carbon::parse($cotModel->fecha_fin)->format('d-m-y');
            $fechasEvento = $fIni . ' – ' . $fFin;

            // Espacios reservados
            $espaciosNombres = $cotModel->tarifas->map(function ($t) {
                return $t->espacio ? $t->espacio->nombre : null;
            })->filter()->unique()->values()->implode(', ');

            // Pagos y montos dinámicos (anticipo del 20% al 100%)
            $montoTotal = (float) $cotModel->monto_total;
            $primerPago = $cotModel->pagos->first();
            $montoAnticipoPagado = $primerPago ? (float) $primerPago->monto_pagado : round($montoTotal * 0.20, 2);
            $porcentajeAnticipo = $montoTotal > 0 ? round(($montoAnticipoPagado / $montoTotal) * 100) : 20;
            $saldoMonto = max(0, round($montoTotal - $montoAnticipoPagado, 2));
            $porcentajeSaldo = max(0, 100 - $porcentajeAnticipo);
            $garantia20 = round($montoTotal * 0.20, 2);

            // Primer pago registrado (anticipo)
            $anticipoEstado = $primerPago ? 'Pagado' : 'Pendiente';
            $anticipoComprobante = $primerPago ? ($primerPago->nro_comprobante ?? '-') : '-';
            $saldoEstado = $saldoMonto <= 0.01 ? 'Cancelado' : 'Pendiente';

            // Fecha emisión de la reserva
            $fechaReservaCarbon = Carbon::parse($reserva->fecha_reserva);
            $fechaEmisionStr = 'La Paz, ' . $fechaReservaCarbon->locale('es')->translatedFormat('d \d\e F \d\e Y');

            // Logo
            $logoPath = public_path('image/logo.png');
            $logoBase64 = '';
            if (file_exists($logoPath)) {
                $type = pathinfo($logoPath, PATHINFO_EXTENSION);
                $data = file_get_contents($logoPath);
                $logoBase64 = 'data:image/' . $type . ';base64,' . base64_encode($data);
            }

            $datos = [
                'codigo_reserva' => $reserva->codigo,
                'codigo_cotizacion' => $cotModel->codigo,
                'fecha_emision' => $fechaEmisionStr,
                'ejecutivo_comercial' => $cotModel->user ? $cotModel->user->name : 'Patricia Castillo Santander',
                'cliente_nombre' => $clientePrincipal ? $clientePrincipal->nombre : 'Sin especificar',
                'nit' => $clientePrincipal ? ($clientePrincipal->ci_nit ?? $clientePrincipal->nit ?? '-') : '-',
                'contacto_nombre' => $contactoInfo ? $contactoInfo->nombre : ($clientePrincipal ? $clientePrincipal->nombre : '-'),
                'telefono' => $tel ?: '-',
                'nombre_evento' => $cotModel->nombre_evento ?: ($cotModel->descripcion ?: 'Sin especificar'),
                'tipo_evento' => $cotModel->evento ? $cotModel->evento->descripcion : 'Evento Corporativo',
                'descripcion' => $cotModel->descripcion,
                'fechas_evento' => $fechasEvento,
                'espacios' => $espaciosNombres ?: 'Espacios según cotización',
                'anticipo_monto' => $montoAnticipoPagado,
                'anticipo_porcentaje' => $porcentajeAnticipo,
                'anticipo_estado' => $anticipoEstado,
                'anticipo_comprobante' => $anticipoComprobante,
                'saldo_monto' => $saldoMonto,
                'saldo_porcentaje' => $porcentajeSaldo,
                'saldo_estado' => $saldoEstado,
                'garantia_monto' => $garantia20,
                'total_cotizacion' => $montoTotal,
                'jefe_ucfchm' => $reserva->jefe_ucfchm ?? 'Sergio N. Rivera Céspedes',
            ];

            $pdf = Pdf::loadView('cotizaciones.ficha_reserva_pdf', compact('datos', 'logoBase64'))
                ->setPaper('a4', 'portrait')
                ->setOptions([
                    'isHtml5ParserEnabled' => true,
                    'isRemoteEnabled' => true,
                    'defaultFont' => 'sans-serif'
                ]);

            $nombreArchivo = 'Ficha_Reserva_' . str_replace('/', '-', $reserva->codigo) . '.pdf';
            return $pdf->stream($nombreArchivo);
        } catch (\Exception $e) {
            \Log::error("Error al generar PDF Ficha de Reserva: " . $e->getMessage());
            return response()->json(['error' => 'Error al generar el PDF de reserva', 'message' => $e->getMessage()], 500);
        }
    }
}
