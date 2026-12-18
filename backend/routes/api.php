<?php

use App\Http\Controllers\AuthController;
use App\Http\Controllers\ClienteController;
use App\Http\Controllers\CotizacionController;
use App\Http\Controllers\EventoController;
use App\Http\Controllers\TemporadaController;
use App\Http\Controllers\EspacioController;
use App\Http\Controllers\BloqueController;
use App\Http\Controllers\TipoEspacioController;
use App\Http\Controllers\PagoController;
use App\Http\Controllers\RespaldoController;
use App\Http\Controllers\BitacoraComercialController;
use App\Http\Controllers\ServicioController;
use App\Http\Controllers\TarifaController;
use App\Http\Controllers\BancoController;
use App\Http\Controllers\TipoRespaldoController;
use App\Http\Controllers\TipoInteraccionComercialController;
use App\Http\Controllers\ReservaController;
use App\Http\Controllers\MontajeDesmontajeController;
use App\Http\Controllers\RevisionLegalController;
use App\Http\Controllers\UserController;
use App\Http\Controllers\DocumentoCotizacionController;
use App\Http\Controllers\DocumentoUafController;
use App\Http\Controllers\PlantillaDocumentoController;
use App\Http\Controllers\NotificacionController;
use App\Http\Controllers\BitacoraController;
use App\Http\Controllers\EstadoController;
use App\Http\Controllers\ResultadoHabilitacionController;
use App\Http\Controllers\TipoDocumentoUafController;
use App\Http\Controllers\FaseOcupacionController;
use App\Http\Controllers\CargoController;
use App\Http\Controllers\AreaController;
use App\Http\Controllers\ReporteController;
use Illuminate\Support\Facades\Route;

Route::prefix('/v1/auth')->group(function () {
    Route::post('/login', [AuthController::class, 'funLogin']);
    // Registro público deshabilitado: los usuarios los crea el Administrador (/api/users)
    
    Route::middleware('auth:sanctum')->group(function () {
        Route::get('/profile', [AuthController::class, 'funProfile']);   
        Route::put('/profile', [AuthController::class, 'updateProfile']);   
        Route::put('/password', [AuthController::class, 'updatePassword']);   
        Route::post('/logout', [AuthController::class, 'funLogout']);
        Route::get('/me', [AuthController::class, 'me']);
    });
});

Route::middleware('auth:sanctum')->group(function () {
    // Clientes
    Route::get('/cliente/naturalezas-juridicas', [ClienteController::class, 'naturalezasJuridicas']);
    Route::get('/cliente/naturalezas-juridicas/requisitos', [ClienteController::class, 'requisitosNaturalezas']);
    Route::get('/cliente/instituciones', [ClienteController::class, 'clienteInstituciones']);
    Route::get('/cliente/contactos', [ClienteController::class, 'clienteContactos']);
    Route::get('/cliente/instituciones/{id}/contactos', [ClienteController::class, 'clienteInstitucionesContactos']);
    Route::get('/cliente/{cliente}/cotizaciones-tramite', [ClienteController::class, 'cotizacionesTramite']);
    Route::post('/cliente/{cliente}/desvincular', [ClienteController::class, 'desvincular']);
    Route::apiResource('cliente', ClienteController::class);  

    // Eventos y Espacios
    Route::apiResource('eventos', EventoController::class);
    Route::apiResource('temporadas', TemporadaController::class);
    Route::put('espacios/{id}/tarifas', [EspacioController::class, 'actualizarTarifas']);
    Route::get('espacios/disponibilidad', [EspacioController::class, 'disponibilidad']);
    Route::get('espacios/calendario', [EspacioController::class, 'calendario']);
    Route::apiResource('espacios', EspacioController::class);
    Route::apiResource('bloques', BloqueController::class);
    Route::apiResource('tipo-espacios', TipoEspacioController::class);

    // Conversión HTML Canvas a PDF o Word (disponible para usuarios autenticados en Studio y Cotizaciones)
    Route::post('plantillas-documentos/html-a-pdf', [PlantillaDocumentoController::class, 'htmlAPdf']);
    Route::post('plantillas-documentos/html-a-docx', [PlantillaDocumentoController::class, 'htmlADocx']);

    // Plantillas de Documentos (solo Administrador)
    Route::middleware('permission:catalogos.gestionar')->group(function () {
        Route::post('plantillas-documentos/upload-imagen', [PlantillaDocumentoController::class, 'uploadImagen']);
        Route::apiResource('plantillas-documentos', PlantillaDocumentoController::class);
    });

    // Usuarios y Roles (solo Administrador)
    Route::middleware('permission:usuarios.gestionar')->group(function () {
        Route::get('roles', [UserController::class, 'roles']);
        Route::patch('users/{user}/toggle-activo', [UserController::class, 'toggleActivo']);
        Route::apiResource('users', UserController::class);
    });

    // Cotizaciones (lectura filtrada por rol en el controlador)
    Route::get('cotizaciones', [CotizacionController::class, 'index']);
    Route::get('cotizaciones/{cotizacione}', [CotizacionController::class, 'show']);
    Route::middleware('permission:cotizaciones.crear')->group(function () {
        Route::post('cotizaciones/preview', [CotizacionController::class, 'preview']);
        Route::post('cotizaciones', [CotizacionController::class, 'store']);
    });
    Route::middleware('permission:cotizaciones.editar')->group(function () {
        Route::match(['put', 'patch'], 'cotizaciones/{cotizacione}', [CotizacionController::class, 'update']);
        Route::delete('cotizaciones/{cotizacione}', [CotizacionController::class, 'destroy']);
    });

    Route::prefix('cotizaciones/{id}')->group(function () {
        Route::get('imprimir', [CotizacionController::class, 'imprimir']);
        Route::get('ficha-reserva-pdf', [ReservaController::class, 'imprimirFichaReserva']);
        Route::get('respaldos', [RespaldoController::class, 'index']);
        Route::get('bitacora-comercial', [BitacoraComercialController::class, 'index']);

        // Paso 2: Confirmación de reserva (Técnico Comercial)
        Route::middleware('permission:reservas.confirmar')->group(function () {
            Route::post('confirmar-reserva', [ReservaController::class, 'confirmarReserva']);
            Route::post('finalizar-paso-1', [ReservaController::class, 'finalizarPaso1']);
            Route::post('subir-respaldo', [RespaldoController::class, 'store']);
        });

        // Pagos con boucher (Técnico Comercial)
        Route::post('registrar-pago', [PagoController::class, 'registrarPago'])
            ->middleware('permission:pagos.registrar');
        Route::delete('pagos/{pagoId}', [PagoController::class, 'eliminarPago'])
            ->middleware('permission:pagos.registrar');
        // En espera → Liquidación (saldo, garantía y su nota de factura firmada)
        Route::post('enviar-liquidacion', [PagoController::class, 'enviarALiquidacion'])
            ->middleware('permission:pagos.registrar');

        // Bitácora Comercial (Comercial, UAF, Legal, Admin)
        Route::post('bitacora-comercial', [BitacoraComercialController::class, 'store']);

        // Formulario estructurado de Verificación de Habilitación / Inhabilitación
        Route::get('verificacion-habilitacion/formulario', [DocumentoCotizacionController::class, 'formularioVerificacionHabilitacion']);

        // Nota Interna de Remisión de Depósito y Emisión de Factura
        Route::get('emision-factura/formulario', [DocumentoCotizacionController::class, 'formularioEmisionFactura']);
        Route::post('emision-factura', [DocumentoCotizacionController::class, 'guardarEmisionFactura'])
            ->middleware('permission:cotizaciones.editar');
        Route::post('uaf-documentos', [DocumentoUafController::class, 'subirDocumento'])
            ->middleware('permission:uaf.subir_c21_factura|uaf.ver_con_boucher');
        Route::post('uaf-devolver-comercial', [DocumentoUafController::class, 'devolverAComercial'])
            ->middleware('permission:uaf.subir_c21_factura|uaf.ver_con_boucher');
        Route::post('verificacion-habilitacion', [DocumentoCotizacionController::class, 'guardarVerificacionHabilitacion'])
            ->middleware('permission:cotizaciones.editar');

        // Acta de Reunión Operativa (estado Acta); su PDF firmado va por documentos/{tipo}/subir-firmado
        Route::get('acta-reunion-operativa/formulario', [DocumentoCotizacionController::class, 'formularioActaReunion']);
        Route::post('acta-reunion-operativa', [DocumentoCotizacionController::class, 'guardarActaReunion'])
            ->middleware('permission:cotizaciones.editar');

        // Informe de Inicio (se entrega en Word); su PDF firmado va por documentos/{tipo}/subir-firmado
        Route::get('informe-inicio/formulario', [DocumentoCotizacionController::class, 'formularioInformeInicio']);
        Route::post('informe-inicio', [DocumentoCotizacionController::class, 'guardarInformeInicio'])
            ->middleware('permission:cotizaciones.editar');

        // Revisión legal: Comercial envía el expediente con el Informe de Inicio firmado; Legal sube el contrato y lo devuelve
        Route::post('enviar-legal', [RevisionLegalController::class, 'enviarALegal'])
            ->middleware('permission:cotizaciones.editar');
        Route::post('contrato-arrendamiento', [RevisionLegalController::class, 'subirContrato'])
            ->middleware('permission:legal.revisar');
        Route::post('legal-devolver-comercial', [RevisionLegalController::class, 'devolverAComercial'])
            ->middleware('permission:legal.revisar');

        // Montaje y desmontaje (última etapa): documentos en orden; el PDF firmado de los Word va por documentos/{tipo}/subir-firmado
        Route::get('montaje-desmontaje', [MontajeDesmontajeController::class, 'pasos']);
        Route::get('logistica-evento/formulario', [MontajeDesmontajeController::class, 'formularioLogistica']);
        Route::post('logistica-evento', [MontajeDesmontajeController::class, 'guardarLogistica'])
            ->middleware('permission:cotizaciones.editar');
        Route::get('nota-seguridad/formulario', [MontajeDesmontajeController::class, 'formularioSeguridad']);
        Route::post('nota-seguridad', [MontajeDesmontajeController::class, 'guardarSeguridad'])
            ->middleware('permission:cotizaciones.editar');
        Route::get('registro-vehiculos/formulario', [MontajeDesmontajeController::class, 'formularioVehiculos']);
        Route::post('registro-vehiculos', [MontajeDesmontajeController::class, 'guardarVehiculos'])
            ->middleware('permission:cotizaciones.editar');
        Route::post('acta-ambientes/{tipo}', [MontajeDesmontajeController::class, 'subirActa'])
            ->whereIn('tipo', ['entrega', 'devolucion'])
            ->middleware('permission:cotizaciones.editar');
        Route::get('informe-cierre/formulario', [MontajeDesmontajeController::class, 'formularioCierre']);
        Route::post('informe-cierre', [MontajeDesmontajeController::class, 'guardarCierre'])
            ->middleware('permission:cotizaciones.editar');

        // Documentos legales según naturaleza jurídica del cliente
        Route::get('documentos-legales', [DocumentoCotizacionController::class, 'documentosLegales']);
        Route::post('documentos-legales', [DocumentoCotizacionController::class, 'subirDocumentoLegal'])
            ->middleware('permission:cotizaciones.editar');
        Route::delete('documentos-legales/{docLegalId}', [DocumentoCotizacionController::class, 'eliminarDocumentoLegal'])
            ->middleware('permission:cotizaciones.editar');

        // Documentos base (Solicitud de Arrendamiento y Verificación de Habilitación)
        Route::post('documentos-base', [CotizacionController::class, 'subirDocumentosBase'])
            ->middleware('permission:cotizaciones.editar');

        // Documentos de Respuesta a Cotización (respuesta-arrendamiento, respuesta-servicios-adicionales)
        Route::get('documentos/{documentoId}/pdf', [DocumentoCotizacionController::class, 'verPdf'])
            ->whereNumber('documentoId');
        Route::get('documentos/{documentoId}/docx', [DocumentoCotizacionController::class, 'verWord'])
            ->whereNumber('documentoId');
        Route::get('documentos/{tipo}/formulario', [DocumentoCotizacionController::class, 'formularioPorTipo']);
        Route::post('documentos/{tipo}', [DocumentoCotizacionController::class, 'guardarPorTipo'])
            ->middleware('permission:cotizaciones.editar');
        Route::post('documentos/{tipo}/subir-firmado', [DocumentoCotizacionController::class, 'subirFirmadoPorTipo'])
            ->middleware('permission:cotizaciones.editar');
    });

    // Módulo Administrativo / Pagos
    Route::get('administrativo/pagos-pendientes', [PagoController::class, 'pagosPendientes']);
    Route::get('notificaciones/pendientes', [NotificacionController::class, 'pendientes']);
    Route::put('pagos/{id}/verificar', [PagoController::class, 'verificarPago'])
        ->middleware('permission:uaf.subir_c21_factura');

    // Tarifas y Servicios
    Route::get('servicios/ocupacion', [ServicioController::class, 'ocupacion']);
    Route::apiResource('servicios', ServicioController::class);
    Route::get('tarifas/espacio/{espacioId}/temporada/{temporadaId}/evento/{eventoId}', [TarifaController::class, 'getByFiltro']);
    Route::get('tarifas/espacio/{espacioId}/temporada/{temporadaId}', [TarifaController::class, 'getByEspacioAndTemporada']);
    Route::get('tarifas/espacio/{espacioId}/baja', [TarifaController::class, 'getBajasByEspacio']);
    Route::get('tarifas/espacio/{espacioId}/alta', [TarifaController::class, 'getAltasByEspacio']);
    Route::get('tarifas/espacio/{espacioId}', [TarifaController::class, 'getByEspacio']);
    Route::apiResource('tarifas', TarifaController::class);

    // Lookups Maestros
    Route::get('bancos', [BancoController::class, 'index']);
    Route::get('estados', [EstadoController::class, 'index']);
    Route::get('reportes/comercial', [ReporteController::class, 'comercial'])->middleware('permission:reportes.ver');
    Route::get('resultados-habilitacion', [ResultadoHabilitacionController::class, 'index']);
    Route::get('tipos-documento-uaf', [TipoDocumentoUafController::class, 'index']);
    Route::get('fases-ocupacion', [FaseOcupacionController::class, 'index']);
    Route::get('cargos', [CargoController::class, 'index']);
    Route::get('firmantes', [CargoController::class, 'firmantes']);
    Route::get('areas', [AreaController::class, 'index']);
    Route::get('tipo-respaldos', [TipoRespaldoController::class, 'index']);
    Route::get('tipo-interacciones-comerciales', [TipoInteraccionComercialController::class, 'index']);

    // Auditoría y Bitácora del Sistema
    Route::get('bitacora', [BitacoraController::class, 'index']);
    Route::get('bitacora/sesiones', [BitacoraController::class, 'sesiones']);
});
