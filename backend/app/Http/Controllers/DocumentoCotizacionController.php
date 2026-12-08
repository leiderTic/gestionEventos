<?php

namespace App\Http\Controllers;

use App\Models\Acta;
use App\Models\ActaAsistente;
use App\Models\Cliente;
use App\Models\Cotizacion;
use App\Models\Estado;
use App\Models\CotizacionDocumento;
use App\Models\PlantillaDocumento;
use App\Models\NaturalezaJuridica;
use App\Models\VerificacionHabilitacion;
use App\Models\DocumentoLegalCotizacion;
use App\Models\RequisitoLegalNaturaleza;
use App\Models\EstadoPago;
use App\Models\Pago;
use App\Models\TipoPago;
use App\Models\ResultadoHabilitacion;
use App\Models\Cargo;
use App\Models\User;
use App\Services\DocumentoWord;
use App\Support\NumeroLiteral;
use Illuminate\Support\Facades\DB;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Storage;
use Barryvdh\DomPDF\Facade\Pdf;
use Carbon\Carbon;
use SimpleSoftwareIO\QrCode\Facades\QrCode;

class DocumentoCotizacionController extends Controller
{
    /**
     * Mensajes de validación de los formularios de documentos: se muestran debajo de cada campo del modal
     * (frontend useErroresValidacion), por eso no repiten el nombre del campo.
     */
    public const MENSAJES_VALIDACION = [
        'required' => 'Este campo es obligatorio.',
        'date' => 'Ingrese una fecha válida.',
        'email' => 'Ingrese un correo electrónico válido.',
        'max' => 'No puede superar :max caracteres.',
        'html_canvas.required' => 'No se pudo capturar el documento del lienzo. Cierre y vuelva a abrir el formulario.',
    ];

    /**
     * Mapa de configuración por tipo de documento oficial.
     */
    private const TIPOS_DOCUMENTO = [
        'RESPUESTA_ARRENDAMIENTO' => [
            'vista' => 'documentos.respuesta_arrendamiento',
            'prefijo_archivo' => 'respuesta_arrendamiento',
            'mensaje_exito' => 'Documento de Respuesta a Solicitud de Arrendamiento generado exitosamente.',
            'qr_titulo' => 'RESPUESTA COTIZACION ARRENDAMIENTO',
        ],
        'RESPUESTA_SERVICIOS_ADICIONALES' => [
            'vista' => 'documentos.respuesta_servicios_adicionales',
            'prefijo_archivo' => 'respuesta_servicios_adicionales',
            'mensaje_exito' => 'Documento de Respuesta a Solicitud de Servicios Adicionales generado exitosamente.',
            'qr_titulo' => 'RESPUESTA SERVICIOS ADICIONALES',
        ],
        'VERIFICACION_HABILITACION' => [
            'vista' => 'documentos.documento_generico',
            'prefijo_archivo' => 'verificacion_habilitacion',
            'mensaje_exito' => 'Formulario de Verificación de Habilitación registrado exitosamente.',
            'qr_titulo' => 'VERIFICACION DE HABILITACION',
        ],
        // Una nota por etapa de cobro: la del anticipo (Cotización) y la de saldo y garantía (En espera)
        'EMISION_FACTURA' => [
            'vista' => 'documentos.documento_generico',
            'prefijo_archivo' => 'emision_factura',
            'mensaje_exito' => 'Nota Interna de Emisión de Factura generada exitosamente.',
            'qr_titulo' => 'SOLICITUD DE EMISION DE FACTURA',
            'editable_en' => Estado::ETAPAS_COBRO,
        ],
        // editable_en: estado(s) en que se registra y firma (sin la clave: Cotización); al_firmar: estado al que pasa el expediente
        'ACTA_REUNION_OPERATIVA' => [
            'vista' => 'documentos.documento_generico',
            'prefijo_archivo' => 'acta_reunion_operativa',
            'mensaje_exito' => 'Acta de Reunión Operativa guardada exitosamente.',
            'qr_titulo' => 'ACTA DE REUNION OPERATIVA',
            'editable_en' => Estado::REUNION_OPERATIVA,
            'al_firmar' => Estado::EN_ESPERA,
        ],
        // Se entrega en Word (formato_salida de su plantilla); el envío al área legal es un paso aparte
        'INFORME_INICIO' => [
            'vista' => 'documentos.documento_generico',
            'prefijo_archivo' => 'informe_inicio',
            'mensaje_exito' => 'Informe de Inicio guardado exitosamente.',
            'qr_titulo' => 'INFORME DE INICIO',
            'editable_en' => Estado::INFORME_INICIO,
        ],
    ];

    /**
     * Actividades del Acta (por su `codigo`) de las que salen los horarios del Informe de Inicio.
     * La entrega de ambientes se cita con la fecha y hora de inicio del montaje.
     */
    private const CONDICIONES_INFORME = [
        'entrega' => 'MONTAJE',
        'montaje' => 'MONTAJE',
        'desmontaje' => 'DESMONTAJE',
        'devolucion' => 'DEVOLUCION',
        'evento' => 'DESARROLLO_EVENTO',
    ];

    /**
     * Precarga de la fecha de cada actividad del Acta (por `codigo` de su plantilla): de la nota de respuesta
     * (montaje / desmontaje) o de las fechas del evento. Una actividad sin regla queda en blanco.
     */
    // Columna de acta_asistentes con el registro que firma, según el grupo
    private const REGISTRO_ASISTENTE_ACTA = [
        ActaAsistente::ORGANIZADOR => 'cliente_id',
        ActaAsistente::CFCM => 'user_id',
    ];

    private const FECHA_CONDICION_ACTA = [
        'ENTREGA_AMBIENTES' => 'montaje',
        'MONTAJE' => 'montaje',
        'INGRESO_ORGANIZADORES' => 'evento',
        'INGRESO_PUBLICO' => 'evento',
        'DESARROLLO_EVENTO' => 'evento',
        'DESMONTAJE' => 'desmontaje',
        'DEVOLUCION' => 'desmontaje',
    ];

    /**
     * Resuelve el código interno a partir del slug de ruta o código directo.
     */
    private function resolverCodigoTipo(string $tipo): string
    {
        return match (strtolower($tipo)) {
            'respuesta-arrendamiento', 'respuesta_arrendamiento' => 'RESPUESTA_ARRENDAMIENTO',
            'respuesta-servicios-adicionales', 'respuesta_servicios_adicionales' => 'RESPUESTA_SERVICIOS_ADICIONALES',
            'verificacion-habilitacion', 'verificacion_habilitacion' => 'VERIFICACION_HABILITACION',
            'emision-factura', 'emision_factura' => 'EMISION_FACTURA',
            'acta-reunion-operativa', 'acta_reunion_operativa' => 'ACTA_REUNION_OPERATIVA',
            'informe-inicio', 'informe_inicio' => 'INFORME_INICIO',
            default => abort(404, 'Tipo de documento no soportado.'),
        };
    }

    /**
     * Días hábiles para formalizar (contados desde la recepción de la nota) y su literal institucional.
     * Si la plantilla fija su propio plazo (parametros_default.plazo_formalizacion_dias, p. ej. Servicios Adicionales)
     * manda ese; si no, el del tipo de evento.
     */
    private function resolverPlazoEvento(Cotizacion $cotizacion, array $params = []): array
    {
        $dias = (int) ($params['plazo_formalizacion_dias'] ?? 0) ?: $cotizacion->evento?->plazo_formalizacion_dias;
        $literal = $dias ? NumeroLiteral::dias($dias, 'habiles') : '';
        return ['dias' => $dias, 'literal' => $literal];
    }

    /**
     * Obtiene los datos iniciales y valores por defecto para el formulario
     * de cualquier documento de respuesta a cotización (Arrendamiento o Servicios Adicionales).
     */
    public function formularioPorTipo($cotizacionId, string $tipo)
    {
        $codigoTipo = $this->resolverCodigoTipo($tipo);

        $cotizacion = Cotizacion::with([
            'evento',
            'clientes.institucion',
            'tarifas.espacio',
            'servicios',
        ])->findOrFail($cotizacionId);

        $plantilla = PlantillaDocumento::where('codigo', $codigoTipo)->first();

        // 1. Destinatario (Persona asociada a la institución, o la persona en sí si no es institución)
        $institucion = $cotizacion->clientes->firstWhere('tipo_cliente_id', 1);
        $contacto = $cotizacion->clientes->firstWhere('tipo_cliente_id', 2);
        $primerCliente = $cotizacion->clientes->first();

        $personaDestinatario = $contacto ?: $primerCliente;
        $destinatarioNombre = $personaDestinatario ? $personaDestinatario->nombre : 'CLIENTE';

        $nombreInstitucion = null;
        if ($institucion) {
            $nombreInstitucion = $institucion->nombre;
        } elseif ($personaDestinatario && $personaDestinatario->institucion) {
            $nombreInstitucion = $personaDestinatario->institucion->nombre;
        }

        $destinatarioCargoInstitucion = $nombreInstitucion
            ? 'ENCARGADO - ' . mb_strtoupper($nombreInstitucion)
            : 'ENCARGADO';

        // 2. Fechas (YYYY-MM-DD para los selectores de fecha y literal para el documento)
        Carbon::setLocale('es');
        $fechaIni = Carbon::parse($cotizacion->fecha_ini);
        $fechaFin = Carbon::parse($cotizacion->fecha_fin);
        $fechaMontaje = $fechaIni->copy()->subDay();
        $fechaDesmontaje = $fechaFin->copy()->addDay();

        $formatoFin = $codigoTipo === 'RESPUESTA_SERVICIOS_ADICIONALES' ? 'd \d\e F \d\e Y' : 'd \d\e F \d\e\l Y';

        if ($fechaIni->equalTo($fechaFin)) {
            $fechasEventoTexto = 'del ' . $fechaIni->translatedFormat($formatoFin);
        } else {
            $fechasEventoTexto = 'del ' . $fechaIni->translatedFormat('d \d\e F') . ' al ' . $fechaFin->translatedFormat($formatoFin);
        }

        $fechaMontajeTexto = $fechaMontaje->translatedFormat('d \d\e F \d\e Y');
        $fechaDesmontajeTexto = $fechaDesmontaje->translatedFormat('d \d\e F \d\e Y');

        // 3. Espacios / Servicios Adicionales
        $espacios = $cotizacion->tarifas
            ->map(fn($t) => $t->espacio ? $t->espacio->nombre : null)
            ->filter()
            ->unique()
            ->values()
            ->implode(', ');

        if ($codigoTipo === 'RESPUESTA_SERVICIOS_ADICIONALES') {
            $serviciosList = $cotizacion->servicios
                ->map(fn($s) => $s->nombre)
                ->filter()
                ->unique()
                ->values()
                ->implode(', ');
            $espacios = $serviciosList ?: ($espacios ?: 'los servicios adicionales solicitados');
        } elseif (empty($espacios)) {
            $espacios = 'las instalaciones solicitadas';
        }

        // 4. Parámetros y contenido estático (textos, logo, marca de agua) de la plantilla
        $params = $plantilla ? ($plantilla->parametros_default ?? []) : [];
        $estatico = $plantilla ? ($plantilla->contenido_estatico ?? []) : [];
        $plazoEvento = $this->resolverPlazoEvento($cotizacion, $params);
        $prefijoCite = $plantilla ? $plantilla->prefijo_cite : 'MEFP/UCPP/ UCFCM/NE N°';

        // 5. Documento previamente guardado (si existe)
        $docExistente = CotizacionDocumento::where('cotizacion_id', $cotizacionId)
            ->where('codigo_tipo', $codigoTipo)
            ->latest()
            ->first();

        $snapshot = $docExistente ? ($docExistente->snapshot_datos ?? []) : [];
        $sujeto = $this->resolverSujetoJuridico($cotizacion);
        // Remitente: el usuario que emite la nota (moscas). Los canales oficiales son los del contacto oficial.
        $remitente = Auth::user();

        return response()->json([
            'cotizacion' => [
                'id' => $cotizacion->id,
                'codigo' => $cotizacion->codigo,
                'evento_nombre' => $cotizacion->nombre_evento ?: ($cotizacion->descripcion ?: ($cotizacion->evento ? $cotizacion->evento->descripcion : 'EVENTO')),
            ],
            'valores_defecto' => [
                // Textos, logo y marca de agua de la plantilla (lo estático); los datos de la nota van después
                ...$estatico,
                'fecha' => $docExistente ? $docExistente->fecha->format('Y-m-d') : Carbon::today()->format('Y-m-d'),
                'cite' => $docExistente ? $docExistente->cite : '',
                'del' => $docExistente ? ($docExistente->del ? Carbon::parse($docExistente->del)->format('Y-m-d') : '') : '',
                'plazo' => $docExistente ? $docExistente->plazo : $plazoEvento['literal'],
                'plazo_dias_evento' => $plazoEvento['dias'],
                // Canales oficiales de coordinación: los mismos en toda nota (usuario marcado como contacto oficial)
                ...User::canalesOficiales(),
                'hoja_ruta' => $docExistente ? $docExistente->hoja_ruta : '',
                'moscas' => $docExistente ? $docExistente->moscas
                    : User::moscas(Cargo::titular(Cargo::JEFE_UNIDAD), Cargo::titular(Cargo::ENCARGADO_COMERCIALIZACION), $remitente),
                'destinatario_nombre' => !empty($snapshot['destinatario_nombre']) ? $snapshot['destinatario_nombre'] : $destinatarioNombre,
                'destinatario_cargo_institucion' => !empty($snapshot['destinatario_cargo_institucion']) ? $snapshot['destinatario_cargo_institucion'] : $destinatarioCargoInstitucion,
                'fecha_evento_ini' => $fechaIni->format('Y-m-d'),
                'fecha_evento_fin' => $fechaFin->format('Y-m-d'),
                'fecha_montaje' => !empty($snapshot['fecha_montaje']) ? $snapshot['fecha_montaje'] : $fechaMontaje->format('Y-m-d'),
                'fecha_desmontaje' => !empty($snapshot['fecha_desmontaje']) ? $snapshot['fecha_desmontaje'] : $fechaDesmontaje->format('Y-m-d'),
                'fechas_evento_texto' => $fechasEventoTexto,
                'fecha_montaje_texto' => !empty($snapshot['fecha_montaje_texto']) ? $snapshot['fecha_montaje_texto'] : $fechaMontajeTexto,
                'fecha_desmontaje_texto' => !empty($snapshot['fecha_desmontaje_texto']) ? $snapshot['fecha_desmontaje_texto'] : $fechaDesmontajeTexto,
                'espacios_texto' => $espacios,
                'evento_nombre' => !empty($snapshot['evento_nombre']) ? $snapshot['evento_nombre'] : ($cotizacion->nombre_evento ?: ($cotizacion->descripcion ?: ($cotizacion->evento ? $cotizacion->evento->descripcion : 'EVENTO'))),
                'prefijo_cite' => $prefijoCite,
                ...PlantillaDocumento::condicionesPago($params),
            ],
            'documento_guardado' => $docExistente ? [
                'id' => $docExistente->id,
                'pdf_url' => $docExistente->pdf_path ? Storage::url($docExistente->pdf_path) : null,
                'pdf_firmado_url' => $docExistente->pdf_firmado_path ? Storage::url($docExistente->pdf_firmado_path) : null,
                'bloqueado' => (bool) $docExistente->bloqueado,
                'fecha_firma' => $docExistente->fecha_firma ? $docExistente->fecha_firma->format('d/m/Y H:i') : null,
                'created_at' => $docExistente->created_at->format('d/m/Y H:i'),
            ] : null,
            'naturaleza_juridica_cliente' => $sujeto['naturaleza']?->nombre,
            'requisitos_filtrados' => $sujeto['naturaleza']?->requisitosNota(),
        ]);
    }

    /**
     * Construye los datos necesarios para renderizar la vista Blade del documento.
     */
    private function prepararDatosDocumento(Request $request, Cotizacion $cotizacion, string $codigoTipo = 'RESPUESTA_ARRENDAMIENTO')
    {
        $plantilla = PlantillaDocumento::where('codigo', $codigoTipo)->first();
        $params = $plantilla ? ($plantilla->parametros_default ?? []) : [];
        $plazoEvento = $this->resolverPlazoEvento($cotizacion, $params);
        $estatico = $plantilla ? ($plantilla->contenido_estatico ?? []) : [];
        $prefijoCite = $plantilla ? $plantilla->prefijo_cite : 'MEFP/UCPP/ UCFCM/NE N°';

        Carbon::setLocale('es');
        $fechaDoc = Carbon::parse($request->input('fecha', Carbon::today()));
        $anio = $fechaDoc->format('Y');
        $fechaFormateada = $fechaDoc->translatedFormat('d \d\e F \d\e Y');

        $cite = $request->input('cite', 'S/N');
        $del = $request->input('del');
        $delTexto = $del ? Carbon::parse($del)->translatedFormat('d \d\e F \d\e Y') : null;

        // Fechas del evento tomadas directamente de la cotización en BD (no editables)
        $formatoFin = $codigoTipo === 'RESPUESTA_SERVICIOS_ADICIONALES' ? 'd \d\e F \d\e Y' : 'd \d\e F \d\e\l Y';
        $fechaIniObj = Carbon::parse($cotizacion->fecha_ini);
        $fechaFinObj = Carbon::parse($cotizacion->fecha_fin ?: $cotizacion->fecha_ini);

        if ($fechaIniObj->equalTo($fechaFinObj)) {
            $fechasEventoTexto = 'del ' . $fechaIniObj->translatedFormat($formatoFin);
        } else {
            $fechasEventoTexto = 'del ' . $fechaIniObj->translatedFormat('d \d\e F') . ' al ' . $fechaFinObj->translatedFormat($formatoFin);
        }

        // Fechas de montaje y desmontaje (editables mediante selector de fecha, formateadas a literal)
        $fechaMontajeRaw = $request->input('fecha_montaje');
        $fechaMontajeObj = $fechaMontajeRaw ? Carbon::parse($fechaMontajeRaw) : $fechaIniObj->copy()->subDay();
        $fechaMontajeTexto = $fechaMontajeObj->translatedFormat('d \d\e F \d\e Y');

        $fechaDesmontajeRaw = $request->input('fecha_desmontaje');
        $fechaDesmontajeObj = $fechaDesmontajeRaw ? Carbon::parse($fechaDesmontajeRaw) : $fechaFinObj->copy()->addDay();
        $fechaDesmontajeTexto = $fechaDesmontajeObj->translatedFormat('d \d\e F \d\e Y');

        // Espacios / Servicios Adicionales (calculado directamente de la cotización)
        $espacios = $cotizacion->tarifas
            ->map(fn($t) => $t->espacio ? $t->espacio->nombre : null)
            ->filter()
            ->unique()
            ->values()
            ->implode(', ');

        if ($codigoTipo === 'RESPUESTA_SERVICIOS_ADICIONALES') {
            $serviciosList = $cotizacion->servicios
                ->map(fn($s) => $s->nombre)
                ->filter()
                ->unique()
                ->values()
                ->implode(', ');
            $espacios = $serviciosList ?: ($espacios ?: 'los servicios adicionales solicitados');
        } elseif (empty($espacios)) {
            $espacios = 'las instalaciones solicitadas';
        }

        $qrTitulo = self::TIPOS_DOCUMENTO[$codigoTipo]['qr_titulo'] ?? 'RESPUESTA COTIZACION';
        $eventoNom = $request->input('evento_nombre') ?: ($cotizacion->nombre_evento ?: ($cotizacion->descripcion ?: ($cotizacion->evento ? $cotizacion->evento->descripcion : 'EVENTO')));
        $qrTexto = "DOC: {$qrTitulo}\nCITE: {$prefijoCite} {$cite}/{$anio}\nEVENTO: {$eventoNom}\nFECHA: {$fechaFormateada}";
        $qrBase64 = base64_encode(QrCode::format('svg')->size(120)->generate($qrTexto));

        $naturalezaCliente = $this->resolverSujetoJuridico($cotizacion)['naturaleza'];

        return [
            'html_canvas' => $request->input('html_canvas'),
            'fecha_formateada' => $fechaFormateada,
            'anio' => $anio,
            'prefijo_cite' => $prefijoCite,
            'cite' => $cite,
            'del_texto' => $delTexto,
            'destinatario_nombre' => $request->input('destinatario_nombre'),
            'destinatario_cargo_institucion' => $request->input('destinatario_cargo_institucion'),
            'evento_nombre' => $request->input('evento_nombre', $cotizacion->nombre_evento ?: ($cotizacion->descripcion ?: ($cotizacion->evento ? $cotizacion->evento->descripcion : ''))),
            'fecha_evento_ini' => $fechaIniObj->format('Y-m-d'),
            'fecha_evento_fin' => $fechaFinObj->format('Y-m-d'),
            'fecha_montaje' => $fechaMontajeObj->format('Y-m-d'),
            'fecha_desmontaje' => $fechaDesmontajeObj->format('Y-m-d'),
            'fechas_evento_texto' => $fechasEventoTexto,
            'fecha_montaje_texto' => $fechaMontajeTexto,
            'fecha_desmontaje_texto' => $fechaDesmontajeTexto,
            'espacios_texto' => $espacios,
            'plazo' => $request->input('plazo', $plazoEvento['literal']),
            ...PlantillaDocumento::condicionesPago($params),
            ...User::canalesOficiales(),
            'hoja_ruta' => $request->input('hoja_ruta'),
            'moscas' => $request->input('moscas'),
            'qr_base64' => $qrBase64,
            'naturaleza_juridica_cliente' => $naturalezaCliente?->nombre,
            'requisitos_filtrados' => $naturalezaCliente?->requisitosNota(),
            'contenido_estatico' => $estatico,
            ...$estatico,
        ];
    }

    /**
     * Reglas de validación para la nota de respuesta a cotización.
     */
    private function reglasValidacionRespuesta(?PlantillaDocumento $plantilla): array
    {
        // La nota de arrendamiento cita las fechas de montaje y desmontaje
        $citaMontaje = ($plantilla?->contenido_estatico['tipo_estructura'] ?? null) === 'arrendamiento';

        return [
            'fecha' => 'required|date',
            'cite' => 'required|string|max:50',
            'plazo' => 'required|string|max:100',
            'destinatario_nombre' => 'required|string',
            'destinatario_cargo_institucion' => 'required|string',
            'hoja_ruta' => 'nullable|string|max:100',
            'moscas' => 'nullable|string|max:100',
            'fecha_montaje' => ($citaMontaje ? 'required' : 'nullable') . '|date',
            'fecha_desmontaje' => ($citaMontaje ? 'required' : 'nullable') . '|date',
            // HTML del lienzo: el PDF del documento es siempre ese HTML impreso por DomPDF
            'html_canvas' => 'required|string',
        ];
    }

    /**
     * Instancia centralizada de DomPDF con opciones institucionales y rutas de fuentes configuradas.
     */
    private function crearInstanciaPdf(string $vista, array $data)
    {
        return Pdf::loadView($vista, $data)
            ->setPaper('letter', 'portrait')
            ->setOptions([
                'font_dir' => storage_path('fonts'),
                'font_cache' => storage_path('fonts'),
                'isHtml5ParserEnabled' => true,
                'isRemoteEnabled' => true,
                'isPhpEnabled' => true,
                'defaultFont' => 'sans-serif',
                'chroot' => [base_path(), public_path(), storage_path()],
            ]);
    }

    /**
     * Guarda los datos y el snapshot en base de datos para cualquier tipo de documento
     * SIN almacenar el PDF sin firmar en disco (el PDF sin firmar se genera al vuelo cuando se requiera).
     * Si el documento ya fue firmado y bloqueado, impide cualquier edición.
     */
    public function guardarPorTipo(Request $request, $cotizacionId, string $tipo)
    {
        $codigoTipo = $this->resolverCodigoTipo($tipo);
        $config = self::TIPOS_DOCUMENTO[$codigoTipo];

        $cotizacion = Cotizacion::with(['evento', 'tarifas.espacio', 'servicios'])->findOrFail($cotizacionId);
        if ($bloqueo = $this->bloqueoEdicion($cotizacion)) {
            return $bloqueo;
        }

        $docExistente = CotizacionDocumento::where('cotizacion_id', $cotizacionId)
            ->where('codigo_tipo', $codigoTipo)
            ->first();

        if ($docExistente && $docExistente->usuario_id && (int) $docExistente->usuario_id !== (int) Auth::id()) {
            return response()->json([
                'message' => 'Otro usuario creó este documento. Solo el usuario que lo registró puede editarlo.',
            ], 403);
        }

        if ($docExistente && ($docExistente->bloqueado || !empty($docExistente->pdf_firmado_path))) {
            return response()->json([
                'message' => 'Este documento ya cuenta con su versión firmada adjunta y se encuentra bloqueado para edición.',
            ], 422);
        }

        $plantilla = PlantillaDocumento::where('codigo', $codigoTipo)->first();
        $request->validate($this->reglasValidacionRespuesta($plantilla), [
            ...self::MENSAJES_VALIDACION,
            'plazo.required' => 'El tipo de evento no tiene plazo de formalización definido.',
            'destinatario_nombre.required' => 'La cotización no tiene destinatario: registre el cliente.',
            'destinatario_cargo_institucion.required' => 'La cotización no tiene el cargo o institución del destinatario.',
        ]);
        $data = $this->prepararDatosDocumento($request, $cotizacion, $codigoTipo);

        $doc = CotizacionDocumento::updateOrCreate(
            [
                'cotizacion_id' => $cotizacion->id,
                'codigo_tipo' => $codigoTipo,
            ],
            [
                'plantilla_id' => $plantilla ? $plantilla->id : null,
                'fecha' => $request->input('fecha'),
                'cite' => $request->input('cite'),
                'del' => $request->input('del'),
                'plazo' => $request->input('plazo'),
                // Se congelan los canales oficiales vigentes al emitir la nota
                ...User::canalesOficiales(),
                'hoja_ruta' => $request->input('hoja_ruta'),
                'moscas' => $request->input('moscas'),
                'snapshot_datos' => $data,
                'pdf_path' => null,
                'usuario_id' => Auth::id(),
            ]
        );

        return response()->json([
            'message' => $config['mensaje_exito'],
            'documento' => $doc,
        ]);
    }

    /**
     * Sube el documento PDF escaneado con firmas (el único que se almacena en disco)
     * y bloquea la edición del documento.
     */
    public function subirFirmadoPorTipo(Request $request, $cotizacionId, string $tipo)
    {
        $codigoTipo = $this->resolverCodigoTipo($tipo);
        $config = self::TIPOS_DOCUMENTO[$codigoTipo];

        $cotizacion = Cotizacion::findOrFail($cotizacionId);
        if ($bloqueo = $this->bloqueoEdicion($cotizacion, $config['editable_en'] ?? Estado::COTIZACION)) {
            return $bloqueo;
        }

        $request->validate([
            'pdf_firmado' => 'required|file|mimes:pdf|max:10240',
        ]);

        // El documento de la etapa actual (un tipo puede repetirse en otra etapa)
        $doc = CotizacionDocumento::where('cotizacion_id', $cotizacionId)
            ->where('codigo_tipo', $codigoTipo)
            ->where('estado_id', $cotizacion->estado_id)
            ->first();

        if (!$doc) {
            return response()->json([
                'message' => 'Primero debe generar y emitir el documento antes de subir la versión firmada.',
            ], 422);
        }

        if ($doc->usuario_id && (int) $doc->usuario_id !== (int) Auth::id()) {
            return response()->json([
                'message' => 'Otro usuario creó este documento. Solo el usuario que lo registró puede subir su versión firmada.',
            ], 403);
        }

        if ($doc->bloqueado || !empty($doc->pdf_firmado_path)) {
            return response()->json([
                'message' => 'El documento firmado ya fue registrado previamente y se encuentra bloqueado.',
            ], 422);
        }

        $dir = "expedientes/{$cotizacionId}/documentos";
        Storage::disk('public')->makeDirectory($dir);

        $file = $request->file('pdf_firmado');
        // Sin CITE (p. ej. el Acta) el archivo se nombra con el código de la cotización
        $citeLimpio = preg_replace('/[^A-Za-z0-9_-]/', '_', $doc->cite ?: $cotizacion->codigo);
        $fileName = "{$config['prefijo_archivo']}_firmado_{$citeLimpio}_" . time() . ".pdf";
        $filePath = $file->storeAs($dir, $fileName, 'public');

        $doc->update([
            'pdf_firmado_path' => $filePath,
            'fecha_firma' => Carbon::now(),
            'bloqueado' => true,
        ]);

        if ($codigoTipo === 'VERIFICACION_HABILITACION' && $doc) {
            Cotizacion::where('id', $cotizacionId)->update(['verificacion_habilitacion_path' => $filePath]);
            VerificacionHabilitacion::where('cotizacion_id', $cotizacionId)->update(['bloqueado' => true]);
        }

        // Documentos cuya firma cierra la etapa (el Acta deja el expediente En espera)
        if (!empty($config['al_firmar'])) {
            $cotizacion->cambiarEstado($config['al_firmar'], Auth::user(), 'Firmado: ' . ($doc->plantilla?->nombre ?? $codigoTipo));

            return response()->json([
                'message' => 'Documento firmado adjuntado con éxito. El expediente pasó a ' . Estado::porCodigo($config['al_firmar'])->nombre . '.',
                'documento' => $doc,
                'pdf_firmado_url' => Storage::url($filePath),
                'estado' => $cotizacion->estado,
            ]);
        }

        return response()->json([
            'message' => 'Documento firmado adjuntado con éxito. La edición de este documento ha quedado bloqueada.',
            'documento' => $doc,
            'pdf_firmado_url' => Storage::url($filePath),
        ]);
    }

    /**
     * Genera al vuelo (stream en memoria, sin guardar en disco) el PDF sin firmar
     * a partir de los datos guardados en la base de datos (`snapshot_datos`).
     */
    public function verPdf($cotizacionId, $documentoId)
    {
        $documento = CotizacionDocumento::where('cotizacion_id', $cotizacionId)
            ->findOrFail($documentoId);

        $codigoTipo = $documento->codigo_tipo;
        $config = self::TIPOS_DOCUMENTO[$codigoTipo] ?? self::TIPOS_DOCUMENTO['RESPUESTA_ARRENDAMIENTO'];
        $data = $documento->snapshot_datos ?? [];
        $citeLimpio = preg_replace('/[^A-Za-z0-9_-]/', '_', $documento->cite ?: $documento->cotizacion->codigo);

        if (!empty($data['html_canvas'])) {
            $pdf = PlantillaDocumentoController::construirPdfDesdeHtml($data['html_canvas'], "{$config['prefijo_archivo']}_{$citeLimpio}");
            return $pdf->stream("{$config['prefijo_archivo']}_{$citeLimpio}.pdf");
        }

        $pdf = $this->crearInstanciaPdf($config['vista'], $data);

        return $pdf->stream("{$config['prefijo_archivo']}_{$citeLimpio}.pdf");
    }

    /**
     * Word de un documento cuya plantilla se entrega en .docx (Informe de Inicio): PhpWord convierte el HTML y la hoja
     * congelados al guardarlo, el equivalente de verPdf.
     */
    public function verWord($cotizacionId, $documentoId)
    {
        $cotizacion = Cotizacion::visiblePara(Auth::user())->findOrFail($cotizacionId);
        $documento = CotizacionDocumento::where('cotizacion_id', $cotizacion->id)->findOrFail($documentoId);
        $data = $documento->snapshot_datos ?? [];
        if (empty($data['html_canvas']) || empty($data['hoja'])) {
            return response()->json(['message' => 'El documento no tiene contenido para Word.'], 422);
        }

        $config = self::TIPOS_DOCUMENTO[$documento->codigo_tipo] ?? [];
        $citeLimpio = preg_replace('/[^A-Za-z0-9_-]/', '_', $documento->cite ?: $cotizacion->codigo);
        $nombre = ($config['prefijo_archivo'] ?? 'documento') . "_{$citeLimpio}.docx";

        return response()->download(DocumentoWord::construir($data['html_canvas'], $data['hoja']), $nombre, [
            'Content-Type' => 'application/vnd.openxmlformats-officedocument.wordprocessingml.document',
        ])->deleteFileAfterSend();
    }

    /**
     * Obtiene los datos prellenados desde la cotización, la plantilla VERIFICACION_HABILITACION
     * y el registro existente (si ya fue llenado) para el Formulario de Verificación de Habilitación.
     */
    public function formularioVerificacionHabilitacion($cotizacionId)
    {
        $cotizacion = Cotizacion::with([
            'evento',
            'clientes.institucion',
            'tarifas.espacio',
            'verificacionHabilitacion.usuario',
            'documentos',
        ])->findOrFail($cotizacionId);

        $plantilla = PlantillaDocumento::where('codigo', 'VERIFICACION_HABILITACION')->first();
        $estatico = $plantilla ? ($plantilla->contenido_estatico ?? []) : [];

        // Resolver representante, NIT/CI y teléfono desde los clientes de la cotización
        $institucion = $cotizacion->clientes->firstWhere('tipo_cliente_id', 1);
        $contacto = $cotizacion->clientes->firstWhere('tipo_cliente_id', 2);
        $primerCliente = $cotizacion->clientes->first();
        $persona = $contacto ?: $primerCliente;

        $representanteDefault = $persona?->nombre ?: ($institucion?->nombre ?? '');
        $nitCiParts = array_filter([
            $institucion?->ci_nit,
            ($persona && $persona->ci_nit !== $institucion?->ci_nit) ? $persona->ci_nit : null,
        ]);
        $nitCiDefault = implode(' / ', $nitCiParts);

        $telSource = $persona ?: $institucion;
        $telefonoDefault = '';
        if ($telSource) {
            $movil = $telSource->telefono ? trim(($telSource->telefono_codigo ? '+' . $telSource->telefono_codigo . ' ' : '') . $telSource->telefono) : '';
            $fijo = $telSource->telefono_fijo ?: '';
            $telefonoDefault = implode(' / ', array_filter([$movil, $fijo]));
        }

        // Fechas solicitadas
        Carbon::setLocale('es');
        $fechaIniObj = $cotizacion->fecha_ini ? Carbon::parse($cotizacion->fecha_ini) : null;
        $fechaFinObj = $cotizacion->fecha_fin ? Carbon::parse($cotizacion->fecha_fin) : $fechaIniObj;
        $fechasSolicitadas = '';
        if ($fechaIniObj) {
            $fechasSolicitadas = $fechaIniObj->equalTo($fechaFinObj)
                ? $fechaIniObj->format('d/m/Y')
                : 'Del ' . $fechaIniObj->format('d/m/Y') . ' al ' . $fechaFinObj->format('d/m/Y');
        }

        // Ambientes solicitados
        $ambientes = $cotizacion->tarifas
            ->map(fn($t) => $t->espacio?->nombre)
            ->filter()
            ->unique()
            ->values()
            ->implode(', ');

        $criteriosPlantilla = $estatico['criterios_verificacion'] ?? [];

        $verifExistente = $cotizacion->verificacionHabilitacion;
        $docExistente = $cotizacion->documentos->firstWhere('codigo_tipo', 'VERIFICACION_HABILITACION');

        // Construir arreglo de respuestas inicial (conservando las guardadas si existen)
        $respuestasGuardadas = $verifExistente ? ($verifExistente->criterios_respuestas ?? []) : [];
        $criteriosRespuestas = [];
        foreach ($criteriosPlantilla as $idx => $textoCriterio) {
            $guardada = $respuestasGuardadas[$idx] ?? null;
            $criteriosRespuestas[] = [
                'numero' => $idx + 1,
                'criterio' => $textoCriterio,
                'respuesta' => is_array($guardada) ? ($guardada['respuesta'] ?? null) : null,
            ];
        }

        return response()->json([
            'plantilla' => [
                'id' => $plantilla?->id,
                'codigo' => $plantilla?->codigo ?? 'VERIFICACION_HABILITACION',
                'titulo' => $plantilla?->titulo ?? 'FORMULARIO DE VERIFICACIÓN DE HABILITACIÓN / INHABILITACIÓN DEL ARRENDATARIO',
                'contenido_estatico' => $estatico,
            ],
            'datos_cotizacion' => [
                'cotizacion_id' => $cotizacion->id,
                'codigo' => $cotizacion->codigo,
                'denominacion_evento' => $cotizacion->nombre_evento ?: ($cotizacion->descripcion ?? ''),
                'fechas_solicitadas' => $fechasSolicitadas,
                'ambientes_solicitados' => $ambientes ?: 'Por definir',
                'tipo_evento' => $cotizacion->evento?->descripcion ?? 'No especificado',
                'fecha_creacion' => $cotizacion->created_at ? Carbon::parse($cotizacion->created_at)->format('Y-m-d') : Carbon::today()->format('Y-m-d'),
            ],
            'valores_formulario' => [
                'fecha_solicitud' => $verifExistente?->fecha_solicitud
                    ? Carbon::parse($verifExistente->fecha_solicitud)->format('Y-m-d')
                    : ($cotizacion->created_at ? Carbon::parse($cotizacion->created_at)->format('Y-m-d') : Carbon::today()->format('Y-m-d')),
                'representante' => $verifExistente?->representante ?? $representanteDefault,
                'nit_ci' => $verifExistente?->nit_ci ?? $nitCiDefault,
                'telefono_contacto' => $verifExistente?->telefono_contacto ?? $telefonoDefault,
                'criterios_respuestas' => $criteriosRespuestas,
                'resultado' => $verifExistente?->resultado?->codigo,
                'justificacion' => $verifExistente?->justificacion ?? '',
            ],
            'opciones_resultado' => ResultadoHabilitacion::activos(),
            'verificacion' => $verifExistente,
            'documento' => $docExistente,
        ]);
    }

    /**
     * Registra o actualiza el Formulario de Verificación de Habilitación en verificaciones_habilitacion
     * y su snapshot histórico en cotizacion_documentos.
     */
    public function guardarVerificacionHabilitacion(Request $request, $cotizacionId)
    {
        $cotizacion = Cotizacion::with(['evento', 'clientes', 'tarifas.espacio', 'verificacionHabilitacion'])->findOrFail($cotizacionId);

        if ($bloqueo = $this->bloqueoEdicion($cotizacion)) {
            return $bloqueo;
        }

        $docExistente = CotizacionDocumento::where('cotizacion_id', $cotizacionId)
            ->where('codigo_tipo', 'VERIFICACION_HABILITACION')
            ->first();

        if ($docExistente && $docExistente->usuario_id && (int) $docExistente->usuario_id !== (int) Auth::id()) {
            return response()->json([
                'message' => 'Otro usuario creó este documento. Solo el usuario que lo registró puede editarlo.',
            ], 403);
        }

        if (($docExistente && ($docExistente->bloqueado || !empty($docExistente->pdf_firmado_path)))
            || ($cotizacion->verificacionHabilitacion && $cotizacion->verificacionHabilitacion->bloqueado)) {
            return response()->json([
                'message' => 'Esta verificación ya cuenta con su versión firmada adjunta y se encuentra bloqueada para edición.',
            ], 422);
        }

        $validated = $request->validate([
            'fecha_solicitud' => 'required|date',
            'representante' => 'nullable|string|max:255',
            'nit_ci' => 'nullable|string|max:100',
            'telefono_contacto' => 'nullable|string|max:100',
            'criterios_respuestas' => 'required|array|min:1',
            'criterios_respuestas.*.numero' => 'required|integer|min:1',
            'criterios_respuestas.*.criterio' => 'required|string',
            'criterios_respuestas.*.respuesta' => 'required|in:si,no',
            'resultado' => 'required|string|exists:resultados_habilitacion,codigo',
            // Obligatoria cuando el resultado elegido la exige (regla del catálogo resultados_habilitacion)
            'justificacion' => [
                Rule::requiredIf(fn () => (bool) ResultadoHabilitacion::where('codigo', $request->input('resultado'))->value('requiere_justificacion')),
                'nullable', 'string', 'max:4000',
            ],
            'html_canvas' => 'required|string',
        ], [
            ...self::MENSAJES_VALIDACION,
            'criterios_respuestas.required' => 'La plantilla no tiene criterios de verificación.',
            'criterios_respuestas.*.respuesta.required' => 'Marque Sí o No en este criterio.',
            'criterios_respuestas.*.respuesta.in' => 'Marque Sí o No en este criterio.',
            'resultado.required' => 'Seleccione el resultado de la verificación.',
            'justificacion.required' => 'La justificación es obligatoria con este resultado.',
        ]);

        $resultado = ResultadoHabilitacion::where('codigo', $validated['resultado'])->firstOrFail();

        $plantilla = PlantillaDocumento::where('codigo', 'VERIFICACION_HABILITACION')->first();
        $estatico = $plantilla ? ($plantilla->contenido_estatico ?? []) : [];

        Carbon::setLocale('es');
        $fechaIniObj = $cotizacion->fecha_ini ? Carbon::parse($cotizacion->fecha_ini) : null;
        $fechaFinObj = $cotizacion->fecha_fin ? Carbon::parse($cotizacion->fecha_fin) : $fechaIniObj;
        $fechasSolicitadas = $fechaIniObj
            ? ($fechaIniObj->equalTo($fechaFinObj) ? $fechaIniObj->format('d/m/Y') : 'Del ' . $fechaIniObj->format('d/m/Y') . ' al ' . $fechaFinObj->format('d/m/Y'))
            : '';

        $ambientes = $cotizacion->tarifas
            ->map(fn($t) => $t->espacio?->nombre)
            ->filter()
            ->unique()
            ->values()
            ->implode(', ');

        // Resolver datos preliminares directamente desde los clientes de la cotización (no editables)
        $institucion = $cotizacion->clientes->firstWhere('tipo_cliente_id', 1);
        $contacto = $cotizacion->clientes->firstWhere('tipo_cliente_id', 2);
        $primerCliente = $cotizacion->clientes->first();
        $persona = $contacto ?: $primerCliente;

        $representanteBd = $persona?->nombre ?: ($institucion?->nombre ?? ($validated['representante'] ?? ''));
        $nitCiParts = array_filter([
            $institucion?->ci_nit,
            ($persona && $persona->ci_nit !== $institucion?->ci_nit) ? $persona->ci_nit : null,
        ]);
        $nitCiBd = implode(' / ', $nitCiParts) ?: ($validated['nit_ci'] ?? '');

        $telSource = $persona ?: $institucion;
        $telefonoBd = '';
        if ($telSource) {
            $movil = $telSource->telefono ? trim(($telSource->telefono_codigo ? '+' . $telSource->telefono_codigo . ' ' : '') . $telSource->telefono) : '';
            $fijo = $telSource->telefono_fijo ?: '';
            $telefonoBd = implode(' / ', array_filter([$movil, $fijo]));
        }
        $telefonoBd = $telefonoBd ?: ($validated['telefono_contacto'] ?? '');

        $snapshot = [
            'tipo_estructura' => 'formulario_verificacion',
            'fecha_solicitud' => $validated['fecha_solicitud'],
            'denominacion_evento' => $cotizacion->nombre_evento ?: ($cotizacion->descripcion ?? ''),
            'fechas_solicitadas' => $fechasSolicitadas,
            'ambientes_solicitados' => $ambientes,
            'representante' => trim($representanteBd),
            'nit_ci' => trim($nitCiBd),
            'telefono_contacto' => trim($telefonoBd),
            'tipo_evento' => $cotizacion->evento?->descripcion ?? '',
            'criterios_respuestas' => $validated['criterios_respuestas'],
            'resultado' => $resultado->codigo,
            'opciones_resultado' => ResultadoHabilitacion::activos()->map(fn($r) => ['codigo' => $r->codigo, 'texto' => $r->texto_dictamen])->all(),
            'justificacion' => isset($validated['justificacion']) ? trim($validated['justificacion']) : '',
            'plantilla_estatico' => $estatico,
            'html_canvas' => $validated['html_canvas'] ?? null,
        ];

        $result = DB::transaction(function () use ($cotizacion, $plantilla, $validated, $resultado, $snapshot, $representanteBd, $nitCiBd, $telefonoBd) {
            $doc = CotizacionDocumento::updateOrCreate(
                [
                    'cotizacion_id' => $cotizacion->id,
                    'codigo_tipo' => 'VERIFICACION_HABILITACION',
                ],
                [
                    'plantilla_id' => $plantilla?->id,
                    'fecha' => $validated['fecha_solicitud'],
                    'cite' => 'VH-' . $cotizacion->codigo,
                    'telefono' => $telefonoBd ?: null,
                    'snapshot_datos' => $snapshot,
                    'usuario_id' => Auth::id(),
                ]
            );

            $verificacion = VerificacionHabilitacion::updateOrCreate(
                ['cotizacion_id' => $cotizacion->id],
                [
                    'plantilla_id' => $plantilla?->id,
                    'cotizacion_documento_id' => $doc->id,
                    'usuario_id' => Auth::id(),
                    'fecha_solicitud' => $validated['fecha_solicitud'],
                    'representante' => trim($representanteBd),
                    'nit_ci' => trim($nitCiBd),
                    'telefono_contacto' => $telefonoBd ?: null,
                    'criterios_respuestas' => $validated['criterios_respuestas'],
                    'resultado_id' => $resultado->id,
                    'justificacion' => isset($validated['justificacion']) ? trim($validated['justificacion']) : null,
                    'bloqueado' => false,
                ]
            );

            return ['verificacion' => $verificacion->load(['resultado', 'usuario']), 'documento' => $doc];
        });

        return response()->json([
            'message' => 'Formulario de Verificación de Habilitación registrado exitosamente.',
            'verificacion' => $result['verificacion'],
            'documento' => $result['documento'],
        ]);
    }

    /**
     * Lista los requisitos legales según la naturaleza jurídica del cliente
     * y los archivos ya subidos para la cotización.
     */
    /**
     * Determina el sujeto jurídico responsable de la solicitud:
     * - Si la cotización tiene Institución (directa o vía contacto->institucion), usa la Institución.
     * - Si es una Persona sin Institución, usa la Persona (por defecto Persona Natural si no tiene naturaleza asignada).
     */
    private function resolverSujetoJuridico(Cotizacion $cotizacion): array
    {
        $cotizacion->loadMissing('clientes.institucion');

        $institucionDirecta = $cotizacion->clientes->firstWhere('tipo_cliente_id', 1);
        $contacto = $cotizacion->clientes->firstWhere('tipo_cliente_id', 2);
        $primerCliente = $cotizacion->clientes->first();

        $institucion = $institucionDirecta ?: $contacto?->institucion;

        if ($institucion) {
            return [
                'es_institucion' => true,
                'solicitante_tipo' => 'INSTITUCION',
                'solicitante_nombre' => $institucion->nombre,
                'cliente' => $institucion,
                'naturaleza' => $institucion->naturalezaJuridica,
            ];
        }

        $persona = $contacto ?: $primerCliente;

        return [
            'es_institucion' => false,
            'solicitante_tipo' => 'PERSONA',
            'solicitante_nombre' => $persona?->nombre ?? 'Solicitante',
            'cliente' => $persona,
            'naturaleza' => $persona?->naturalezaJuridica
                ?? NaturalezaJuridica::where('codigo', NaturalezaJuridica::PERSONA_NATURAL)->first(),
        ];
    }
    public function documentosLegales($cotizacionId)
    {
        $cotizacion = Cotizacion::with(['documentosLegales'])->findOrFail($cotizacionId);
        $sujeto = $this->resolverSujetoJuridico($cotizacion);
        $naturalezaObj = $sujeto['naturaleza'];

        $requisitosDb = collect();
        if ($naturalezaObj) {
            $requisitosDb = RequisitoLegalNaturaleza::where('naturaleza_juridica_id', $naturalezaObj->id)
                ->where('activo', true)
                ->orderBy('orden')
                ->get();
        }

        $requisitosLista = $requisitosDb->map(fn($r) => [
            'id' => $r->id,
            'codigo' => $r->codigo,
            'nombre' => $r->nombre,
            'descripcion' => $r->descripcion,
            'obligatorio' => (bool) $r->obligatorio,
            'orden' => $r->orden,
        ])->values();

        if ($requisitosLista->isEmpty()) {
            $requisitosLista = collect([[
                'id' => null,
                'codigo' => 'GENERAL_1',
                'nombre' => 'Capacidad jurídica para contraer obligaciones',
                'descripcion' => 'Documento que acredite capacidad jurídica para contraer obligaciones de acuerdo a su naturaleza jurídica.',
                'obligatorio' => true,
                'orden' => 1,
            ]]);
        }

        return response()->json([
            'es_institucion' => $sujeto['es_institucion'],
            'solicitante_tipo' => $sujeto['solicitante_tipo'],
            'solicitante_nombre' => $sujeto['solicitante_nombre'],
            'naturaleza_juridica_id' => $naturalezaObj?->id,
            'naturaleza_juridica' => $naturalezaObj?->nombre ?? 'General',
            'titulo_requisitos' => $naturalezaObj?->titulo_documento ?: 'Documentación Legal Requerida',
            'requisitos' => $requisitosLista,
            'subidos' => $cotizacion->documentosLegales
                ->filter(fn($d) => $cotizacion->alcanzo(Estado::VERIFICACION_UAF) || (int) $d->user_id === (int) Auth::id())
                ->map(fn($d) => [
                    'id' => $d->id,
                    'requisito_legal_id' => $d->requisito_legal_id,
                    'requisito_nombre' => $d->requisito_nombre,
                    'nombre_archivo_original' => $d->nombre_archivo_original,
                    'archivo_path' => $d->archivo_path,
                    'estado' => $d->estado ?? 'CARGADO',
                    'user_id' => $d->user_id,
                    'created_at' => $d->created_at?->toIso8601String(),
                ])->values(),
        ]);
    }

    /**
     * Sube o reemplaza un documento legal requerido para la cotización.
     */
    public function subirDocumentoLegal(Request $request, $cotizacionId)
    {
        $cotizacion = Cotizacion::findOrFail($cotizacionId);

        if ($bloqueo = $this->bloqueoEdicion($cotizacion)) {
            return $bloqueo;
        }

        $validated = $request->validate([
            'requisito_legal_id' => 'nullable|integer|exists:requisitos_legales_naturaleza,id',
            'requisito_nombre' => 'required_without:requisito_legal_id|string|max:500',
            'naturaleza_juridica_id' => 'nullable|integer|exists:naturalezas_juridicas,id',
            'archivo' => 'required|file|mimes:pdf,jpg,jpeg,png|max:10240',
        ]);

        $requisitoObj = !empty($validated['requisito_legal_id'])
            ? RequisitoLegalNaturaleza::find($validated['requisito_legal_id'])
            : null;

        $requisitoNombre = $requisitoObj ? $requisitoObj->descripcion : trim($validated['requisito_nombre']);

        $matchKeys = $requisitoObj
            ? ['cotizacion_id' => $cotizacion->id, 'requisito_legal_id' => $requisitoObj->id]
            : ['cotizacion_id' => $cotizacion->id, 'requisito_nombre' => $requisitoNombre];

        $existente = DocumentoLegalCotizacion::where($matchKeys)->first();
        if ($existente && $existente->user_id && (int) $existente->user_id !== (int) Auth::id()) {
            return response()->json([
                'message' => 'Otro usuario subió este documento legal. Solo el usuario que lo cargó puede modificarlo.',
            ], 403);
        }

        $file = $request->file('archivo');
        $path = $file->store("expedientes/{$cotizacion->id}/documentos-legales", 'public');

        $doc = DocumentoLegalCotizacion::updateOrCreate(
            $matchKeys,
            [
                'naturaleza_juridica_id' => $requisitoObj?->naturaleza_juridica_id ?? ($validated['naturaleza_juridica_id'] ?? null),
                'requisito_legal_id' => $requisitoObj?->id,
                'requisito_nombre' => $requisitoNombre,
                'archivo_path' => $path,
                'nombre_archivo_original' => $file->getClientOriginalName(),
                'estado' => 'CARGADO',
                'user_id' => Auth::id(),
            ]
        );

        return response()->json([
            'message' => 'Documento legal cargado correctamente.',
            'documento_legal' => $doc,
        ], 201);
    }
    public function eliminarDocumentoLegal($cotizacionId, $docLegalId)
    {
        $cotizacion = Cotizacion::findOrFail($cotizacionId);
        if ($bloqueo = $this->bloqueoEdicion($cotizacion)) {
            return $bloqueo;
        }

        $doc = DocumentoLegalCotizacion::where('cotizacion_id', $cotizacionId)->findOrFail($docLegalId);
        if ($doc->user_id && (int) $doc->user_id !== (int) Auth::id()) {
            return response()->json([
                'message' => 'Otro usuario subió este documento legal. Solo el usuario que lo cargó puede eliminarlo.',
            ], 403);
        }

        if ($doc->archivo_path && Storage::disk('public')->exists($doc->archivo_path)) {
            Storage::disk('public')->delete($doc->archivo_path);
        }
        $doc->delete();

        return response()->json(['message' => 'Documento legal eliminado.']);
    }

    /**
     * Obtiene datos precargados para el formulario de Nota Interna de Emisión de Factura.
     */
    public function formularioEmisionFactura($cotizacionId)
    {
        $cotizacion = Cotizacion::with([
            'evento',
            'tarifas.espacio',
            'servicios',
            'clientes.institucion',
        ])->findOrFail($cotizacionId);

        $plantilla = PlantillaDocumento::where('codigo', 'EMISION_FACTURA')->first();
        $estatico = $plantilla?->contenido_estatico ?? [];
        $sujeto = $this->resolverSujetoJuridico($cotizacion);

        // La nota de la etapa de cobro actual
        $docExistente = $cotizacion->emisionFacturaDe();
        $snapshot = $docExistente?->snapshot_datos ?? [];

        Carbon::setLocale('es');
        $fechaIni = Carbon::parse($cotizacion->fecha_ini);
        $fechaFin = Carbon::parse($cotizacion->fecha_fin ?: $cotizacion->fecha_ini);
        if ($fechaIni->equalTo($fechaFin)) {
            $fechasEventoTexto = $fechaIni->translatedFormat('d \d\e F \d\e\l Y');
        } else {
            $fechasEventoTexto = 'del ' . $fechaIni->translatedFormat('d \d\e F') . ' al ' . $fechaFin->translatedFormat('d \d\e F \d\e\l Y');
        }

        $espacios = $cotizacion->tarifas
            ->map(fn($t) => $t->espacio?->nombre)
            ->filter()
            ->unique()
            ->values()
            ->implode(', ');
        if (empty($espacios)) {
            $espacios = 'las instalaciones solicitadas';
        }

        $montoTotal = (float) ($cotizacion->monto_total ?? 0);
        $montoCotizadoTexto = number_format($montoTotal, 0, ',', '.');

        $depositosDefault = [];
        $montoFacturable = 0;
        // Solo los depósitos de esta etapa de cobro (los de una etapa anterior ya los remitió su propia nota)
        foreach ($this->depositosPorFacturar($cotizacion) as $idx => $pago) {
            $tipoPago = $pago->tipoPago;
            $montoNum = (float) $pago->monto_pagado;
            if ($tipoPago->cubre_precio) {
                $montoFacturable += $montoNum;
            }

            $depositosDefault[] = [
                'numero' => $idx + 1,
                'tipo_pago' => $tipoPago->nombre,
                'banco_cuenta' => $this->cuentaDeposito($pago),
                'concepto' => $this->conceptoDeposito($pago, $montoTotal),
                'fecha' => $pago->fecha_deposito ? Carbon::parse($pago->fecha_deposito)->format('d/m/Y') : Carbon::today()->format('d/m/Y'),
                'comprobante' => (string) ($pago->nro_comprobante ?? ''),
                'monto' => number_format($montoNum, 2, ',', '.'),
            ];
        }

        if ($montoFacturable <= 0) {
            $montoFacturable = $montoTotal;
        }
        $porcFacturable = $montoTotal > 0 ? round(($montoFacturable / $montoTotal) * 100) : 100;
        $conceptoFacturaDefault = $porcFacturable >= 99
            ? 'PAGO POR 100% DEL ARRENDAMIENTO DE ESPACIO'
            : "PAGO POR {$porcFacturable}% DEL ARRENDAMIENTO DE ESPACIO";

        $clienteSujeto = $sujeto['cliente'];
        $contacto = $cotizacion->clientes->firstWhere('tipo_cliente_id', 2) ?: $cotizacion->clientes->first();

        $facturasDefault = [[
            'nombre' => mb_strtoupper($clienteSujeto?->nombre ?? 'CLIENTE'),
            'nit' => (string) ($clienteSujeto?->ci_nit ?? ''),
            'monto' => number_format($montoFacturable, 2, ',', '.'),
            'concepto' => $conceptoFacturaDefault,
        ]];

        $eventoNombre = $cotizacion->nombre_evento ?: ($cotizacion->descripcion ?: ($cotizacion->evento?->descripcion ?? 'EVENTO'));
        $usuarioActual = Auth::user()->load('cargo');

        // Firmantes congelados en la nota guardada o titulares vigentes de cada cargo
        $firmantes = $this->firmantesEmisionFactura($docExistente);

        return response()->json([
            'bloqueado' => (bool) ($docExistente && ($docExistente->bloqueado || !empty($docExistente->pdf_firmado_path))),
            'documento' => $docExistente,
            // Textos, logo y marca de agua de la plantilla (lo estático) más los firmantes
            'plantilla' => [
                ...$estatico,
                'prefijo_cite' => $plantilla?->prefijo_cite,
                ...$firmantes,
            ],
            'valores_defecto' => [
                'fecha' => $docExistente?->fecha ? $docExistente->fecha->format('Y-m-d') : Carbon::today()->format('Y-m-d'),
                'cite' => $docExistente?->cite ?? '',
                'hoja_ruta' => $docExistente?->hoja_ruta ?? '',
                'moscas' => $docExistente?->moscas ?? User::moscas(
                    Cargo::titular(Cargo::JEFE_UAF), Cargo::titular(Cargo::JEFE_UNIDAD), Cargo::titular(Cargo::ENCARGADO_COMERCIALIZACION), $usuarioActual
                ),
                'remitente_nombre' => $snapshot['remitente_nombre'] ?? $usuarioActual->name,
                'evento_nombre' => $eventoNombre,
                'espacios_texto' => $espacios,
                'fechas_evento_texto' => $fechasEventoTexto,
                'monto_cotizado_texto' => $montoCotizadoTexto,
                'depositos_detalle' => !empty($snapshot['depositos_detalle']) ? $snapshot['depositos_detalle'] : $depositosDefault,
                'facturas_detalle' => !empty($snapshot['facturas_detalle']) ? $snapshot['facturas_detalle'] : $facturasDefault,
                'contacto_entrega_nombre' => !empty($snapshot['contacto_entrega_nombre']) ? $snapshot['contacto_entrega_nombre'] : ($contacto?->nombre ? 'Sr(a). ' . $contacto->nombre : 'Sr. Cliente'),
                'contacto_entrega_telefono' => !empty($snapshot['contacto_entrega_telefono']) ? $snapshot['contacto_entrega_telefono'] : ($contacto?->telefono ?? ''),
            ],
        ]);
    }

    /**
     * Firmantes de la Nota de Emisión de Factura: los ya congelados en la nota o los titulares vigentes.
     */
    private function firmantesEmisionFactura(?CotizacionDocumento $doc): array
    {
        if (!empty($doc?->snapshot_datos['firmantes'])) {
            return $doc->snapshot_datos['firmantes'];
        }

        $cargo = fn(?User $u) => $u?->cargo ? mb_strtoupper($u->cargo->nombre) : '';
        $jefeUaf = Cargo::titular(Cargo::JEFE_UAF);
        $remitente = Auth::user()->load('cargo');

        return [
            'destinatario_nombre' => $jefeUaf?->name ?? '',
            'destinatario_cargo_institucion' => $cargo($jefeUaf),
            'via_personas' => collect([Cargo::titular(Cargo::JEFE_UNIDAD), Cargo::titular(Cargo::ENCARGADO_COMERCIALIZACION)])
                ->filter()->map(fn($u) => ['nombre' => $u->name, 'cargo' => $cargo($u)])->values()->all(),
            'remitente_cargo' => $cargo($remitente),
        ];
    }

    /**
     * Guarda / actualiza la Nota Interna de Emisión de Factura antes de su firma.
     */
    public function guardarEmisionFactura(Request $request, $cotizacionId)
    {
        $cotizacion = Cotizacion::findOrFail($cotizacionId);

        if ($bloqueo = $this->bloqueoEdicion($cotizacion, self::TIPOS_DOCUMENTO['EMISION_FACTURA']['editable_en'])) {
            return $bloqueo;
        }

        $docExistente = $cotizacion->emisionFacturaDe();

        if ($docExistente && $docExistente->usuario_id && (int) $docExistente->usuario_id !== (int) Auth::id()) {
            return response()->json([
                'message' => 'Otro usuario creó este documento. Solo el usuario que lo registró puede editarlo.',
            ], 403);
        }

        if ($docExistente && ($docExistente->bloqueado || !empty($docExistente->pdf_firmado_path))) {
            return response()->json([
                'message' => 'La Nota Interna de Emisión de Factura ya cuenta con su versión firmada y se encuentra bloqueada.',
            ], 422);
        }

        $validated = $request->validate([
            'fecha' => 'required|date',
            'cite' => 'required|string|max:80',
            'hoja_ruta' => 'nullable|string|max:120',
            'moscas' => 'nullable|string|max:80',
            'depositos_detalle' => 'required|array|min:1',
            'facturas_detalle' => 'required|array|min:1',
            'facturas_detalle.*.nombre' => 'required|string|max:255',
            'facturas_detalle.*.nit' => 'required|string|max:50',
            'facturas_detalle.*.monto' => 'required|string|max:50',
            'facturas_detalle.*.concepto' => 'required|string|max:255',
            'contacto_entrega_nombre' => 'required|string|max:200',
            'contacto_entrega_telefono' => 'nullable|string|max:60',
            'html_canvas' => 'required|string',
        ], [
            ...self::MENSAJES_VALIDACION,
            'depositos_detalle.required' => 'La cotización no tiene depósitos registrados para remitir.',
            'facturas_detalle.required' => 'Debe detallar al menos una factura.',
        ]);

        $plantilla = PlantillaDocumento::where('codigo', 'EMISION_FACTURA')->first();

        $doc = CotizacionDocumento::updateOrCreate(
            [
                'cotizacion_id' => $cotizacion->id,
                'codigo_tipo' => 'EMISION_FACTURA',
                'estado_id' => $cotizacion->estado_id,
            ],
            [
                'plantilla_id' => $plantilla?->id,
                'fecha' => $validated['fecha'],
                'cite' => trim($validated['cite']),
                'hoja_ruta' => isset($validated['hoja_ruta']) ? trim($validated['hoja_ruta']) : null,
                'moscas' => isset($validated['moscas']) ? mb_strtoupper(trim($validated['moscas'])) : null,
                'snapshot_datos' => [
                    'remitente_nombre' => Auth::user()->name,
                    'firmantes' => $this->firmantesEmisionFactura($docExistente),
                    'depositos_detalle' => $validated['depositos_detalle'],
                    'facturas_detalle' => $validated['facturas_detalle'],
                    'contacto_entrega_nombre' => trim($validated['contacto_entrega_nombre']),
                    'contacto_entrega_telefono' => isset($validated['contacto_entrega_telefono']) ? trim($validated['contacto_entrega_telefono']) : '',
                    'html_canvas' => $validated['html_canvas'] ?? null,
                ],
                'pdf_path' => null,
                'usuario_id' => Auth::id(),
            ]
        );

        // Los depósitos de la etapa quedan ligados a la nota que los remite
        Pago::whereIn('id', $this->depositosPorFacturar($cotizacion)->pluck('id'))->update(['emision_factura_id' => $doc->id]);

        return response()->json([
            'message' => 'Nota Interna de Emisión de Factura guardada exitosamente.',
            'documento' => $doc,
        ]);
    }

    /**
     * Datos del formulario del Acta de Reunión Operativa: lo fijo de su plantilla, la información general de la
     * cotización (solo lectura) y los valores guardados o precargados (fechas de la nota, asistentes).
     */
    public function formularioActaReunion($cotizacionId)
    {
        $cotizacion = Cotizacion::visiblePara(Auth::user())->with([
            'evento',
            'clientes.institucion',
            'tarifas.espacio',
            'documentos.acta.condiciones',
            'documentos.acta.asistentes',
        ])->findOrFail($cotizacionId);

        $plantilla = PlantillaDocumento::where('codigo', 'ACTA_REUNION_OPERATIVA')->first();
        $estatico = $plantilla?->contenido_estatico ?? [];
        $doc = $cotizacion->documentos->firstWhere('codigo_tipo', 'ACTA_REUNION_OPERATIVA');
        $acta = $doc?->acta;

        $fecha = fn($f) => $f ? Carbon::parse($f)->format('d/m/Y') : '';
        $hora = fn($h) => $h ? substr($h, 0, 5) : '';
        $rango = fn(string $ini, string $fin) => ($ini && $fin && $ini !== $fin) ? "{$ini} al {$fin}" : $ini;

        $fechaEvento = $rango($fecha($cotizacion->fecha_ini), $fecha($cotizacion->fecha_fin));
        $nota = $cotizacion->documentos->firstWhere('codigo_tipo', 'RESPUESTA_ARRENDAMIENTO')?->snapshot_datos ?? [];
        // Fechas que precargan las condiciones (Y-m-d): desde y, si la actividad dura varios días, hasta
        $ymd = fn($f) => $f ? Carbon::parse($f)->format('Y-m-d') : null;
        $finEvento = $ymd($cotizacion->fecha_fin);
        $fechasCondicion = [
            'montaje' => [$ymd($nota['fecha_montaje'] ?? null), null],
            'evento' => [$ymd($cotizacion->fecha_ini), $finEvento !== $ymd($cotizacion->fecha_ini) ? $finEvento : null],
            'desmontaje' => [$ymd($nota['fecha_desmontaje'] ?? null), null],
        ];

        $sujeto = $this->resolverSujetoJuridico($cotizacion);
        $contacto = $cotizacion->clientes->firstWhere('tipo_cliente_id', 2) ?: $cotizacion->clientes->first();

        $condiciones = $acta
            ? $acta->condiciones->map(fn($c) => [
                'codigo' => $c->codigo,
                'actividad_nombre' => $c->actividad_nombre,
                'fecha_desde' => $c->fecha_desde?->format('Y-m-d'),
                'fecha_hasta' => $c->fecha_hasta?->format('Y-m-d'),
                'hora_inicio' => $hora($c->hora_inicio),
                'hora_conclusion' => $hora($c->hora_conclusion),
            ])->values()
            : collect($estatico['actividades_condiciones'] ?? [])->map(function ($a) use ($fechasCondicion) {
                [$desde, $hasta] = $fechasCondicion[self::FECHA_CONDICION_ACTA[$a['codigo'] ?? ''] ?? ''] ?? [null, null];
                return [
                    'codigo' => $a['codigo'] ?? null,
                    'actividad_nombre' => $a['nombre'] ?? '',
                    'fecha_desde' => $desde,
                    'fecha_hasta' => $hasta,
                    'hora_inicio' => '',
                    'hora_conclusion' => '',
                ];
            })->values();

        // Asistentes agregados en el formulario (los precargados se recalculan en el backend)
        $asistentes = fn(string $tipo) => $acta ? $acta->asistentes->where('tipo', $tipo)->where('precargado', false)->map(fn($a) => [
            'id' => $a->{self::REGISTRO_ASISTENTE_ACTA[$tipo]},
            'nombre' => $a->nombre,
            'cargo_entidad' => $a->cargo_entidad ?? '',
            'telefono' => $a->telefono ?? '',
        ])->values() : [];

        return response()->json([
            'bloqueado' => (bool) ($doc && ($doc->bloqueado || !empty($doc->pdf_firmado_path))),
            'documento' => $doc?->withoutRelations(),
            'plantilla' => $estatico,
            // Datos de la cotización (solo lectura), por el `codigo` de cada fila de información general
            'info_general' => [
                'nombre_evento' => $cotizacion->nombre_evento ?: ($cotizacion->descripcion ?? ''),
                'tipo_evento' => $cotizacion->evento?->descripcion ?? '',
                'fecha_evento' => $fechaEvento,
                'lugar_evento' => $cotizacion->tarifas->map(fn($t) => $t->espacio?->nombre)->filter()->unique()->implode(', '),
                'organizador' => $sujeto['solicitante_nombre'],
                'contacto_evento' => collect([$contacto?->nombre, $contacto?->telefono, $contacto?->correo])->filter()->implode(' · '),
            ],
            'valores_defecto' => [
                'fecha' => $doc?->fecha ? $doc->fecha->format('Y-m-d') : Carbon::today()->format('Y-m-d'),
                'hora_inicio' => $hora($acta?->hora_inicio),
                'hora_fin' => $hora($acta?->hora_fin),
                'lugar' => $acta?->lugar ?? ($estatico['lugar_default'] ?? ''),
                'acuerdos_observaciones' => $acta?->acuerdos_observaciones ?? '',
                'condiciones' => $condiciones,
                'asistentes_organizador' => $asistentes(ActaAsistente::ORGANIZADOR),
                'asistentes_cfcm' => $asistentes(ActaAsistente::CFCM),
            ],
            // Por grupo de firmas: el precargado (solo lectura) y las personas que se pueden agregar
            'firmantes' => $this->firmantesActa($cotizacion),
        ]);
    }

    /**
     * Guarda / actualiza el Acta de Reunión Operativa (documento + contenido) antes de su firma.
     */
    public function guardarActaReunion(Request $request, $cotizacionId)
    {
        $cotizacion = Cotizacion::findOrFail($cotizacionId);

        if ($bloqueo = $this->bloqueoEdicion($cotizacion, Estado::REUNION_OPERATIVA)) {
            return $bloqueo;
        }

        $docExistente = CotizacionDocumento::where('cotizacion_id', $cotizacion->id)
            ->where('codigo_tipo', 'ACTA_REUNION_OPERATIVA')
            ->first();

        if ($docExistente && $docExistente->usuario_id && (int) $docExistente->usuario_id !== (int) Auth::id()) {
            return response()->json([
                'message' => 'Otro usuario registró esta acta. Solo el usuario que la registró puede editarla.',
            ], 403);
        }

        if ($docExistente && ($docExistente->bloqueado || !empty($docExistente->pdf_firmado_path))) {
            return response()->json([
                'message' => 'El Acta de Reunión Operativa ya cuenta con su versión firmada y se encuentra bloqueada.',
            ], 422);
        }

        $firmantes = $this->firmantesActa($cotizacion);
        $precargados = collect($firmantes)->map(fn($g) => $g['precargado'])->all();
        $idsElegibles = fn(string $tipo) => collect($firmantes[$tipo]['opciones'])->pluck('id')->all();

        $validated = $request->validate([
            'fecha' => 'required|date',
            'hora_inicio' => 'required|date_format:H:i',
            'hora_fin' => 'nullable|date_format:H:i|after:hora_inicio',
            'lugar' => 'required|string|max:150',
            'acuerdos_observaciones' => 'nullable|string',
            'condiciones' => 'required|array|min:1',
            'condiciones.*.codigo' => 'nullable|string|max:60',
            'condiciones.*.actividad_nombre' => 'required|string|max:255',
            'condiciones.*.fecha_desde' => 'nullable|date',
            'condiciones.*.fecha_hasta' => 'nullable|date|after_or_equal:condiciones.*.fecha_desde',
            'condiciones.*.hora_inicio' => 'nullable|date_format:H:i',
            'condiciones.*.hora_conclusion' => 'nullable|date_format:H:i',
            // Cada grupo necesita al menos un firmante: el precargado o uno agregado
            'asistentes_organizador' => [$precargados[ActaAsistente::ORGANIZADOR] ? 'nullable' : 'required', 'array'],
            // Solo personas de la lista (contactos de la institución / personal activo); sus datos salen de la base
            'asistentes_organizador.*.id' => ['required', 'integer', 'distinct', Rule::in($idsElegibles(ActaAsistente::ORGANIZADOR))],
            'asistentes_cfcm' => [$precargados[ActaAsistente::CFCM] ? 'nullable' : 'required', 'array'],
            'asistentes_cfcm.*.id' => ['required', 'integer', 'distinct', Rule::in($idsElegibles(ActaAsistente::CFCM))],
            'html_canvas' => 'required|string',
        ], [
            ...self::MENSAJES_VALIDACION,
            'date_format' => 'Ingrese una hora válida (HH:MM).',
            'after' => 'Debe ser posterior a la hora de inicio.',
            'after_or_equal' => 'La fecha final no puede ser anterior a la inicial.',
            'distinct' => 'Esta persona ya está en la lista.',
            'in' => 'Seleccione una persona de la lista.',
            'condiciones.required' => 'La plantilla del acta no tiene actividades de condiciones.',
            'asistentes_organizador.required' => 'Registre al menos un asistente del organizador.',
            'asistentes_cfcm.required' => 'Registre al menos un asistente del personal.',
        ]);

        $plantilla = PlantillaDocumento::where('codigo', 'ACTA_REUNION_OPERATIVA')->first();

        return DB::transaction(function () use ($cotizacion, $validated, $plantilla, $firmantes) {
            $doc = CotizacionDocumento::updateOrCreate(
                ['cotizacion_id' => $cotizacion->id, 'codigo_tipo' => 'ACTA_REUNION_OPERATIVA'],
                [
                    'plantilla_id' => $plantilla?->id,
                    'fecha' => $validated['fecha'],
                    'cite' => '',
                    'snapshot_datos' => ['html_canvas' => $validated['html_canvas']],
                    'pdf_path' => null,
                    'usuario_id' => Auth::id(),
                ]
            );

            $acta = Acta::updateOrCreate(
                ['cotizacion_documento_id' => $doc->id],
                [
                    'hora_inicio' => $validated['hora_inicio'],
                    'hora_fin' => $validated['hora_fin'] ?? null,
                    'lugar' => $validated['lugar'],
                    'acuerdos_observaciones' => $validated['acuerdos_observaciones'] ?? null,
                ]
            );

            $acta->condiciones()->delete();
            foreach ($validated['condiciones'] as $idx => $cond) {
                $acta->condiciones()->create([
                    'codigo' => $cond['codigo'] ?? null,
                    'orden' => $idx + 1,
                    'actividad_nombre' => $cond['actividad_nombre'],
                    'fecha_desde' => $cond['fecha_desde'] ?? null,
                    'fecha_hasta' => $cond['fecha_hasta'] ?? null,
                    'hora_inicio' => $cond['hora_inicio'] ?? null,
                    'hora_conclusion' => $cond['hora_conclusion'] ?? null,
                ]);
            }

            $acta->asistentes()->delete();
            foreach ([ActaAsistente::ORGANIZADOR => 'asistentes_organizador', ActaAsistente::CFCM => 'asistentes_cfcm'] as $tipo => $clave) {
                $opciones = collect($firmantes[$tipo]['opciones'])->keyBy('id');
                $filas = collect($validated[$clave] ?? [])->map(fn($a) => [...$opciones[$a['id']], 'precargado' => false]);
                if ($firmantes[$tipo]['precargado']) {
                    $filas->prepend([...$firmantes[$tipo]['precargado'], 'precargado' => true]);
                }
                foreach ($filas->values() as $idx => $asistente) {
                    $acta->asistentes()->create([
                        'tipo' => $tipo,
                        'precargado' => $asistente['precargado'],
                        self::REGISTRO_ASISTENTE_ACTA[$tipo] => $asistente['id'],
                        'orden' => $idx + 1,
                        'nombre' => $asistente['nombre'],
                        'cargo_entidad' => ($asistente['cargo_entidad'] ?? '') ?: null,
                        'telefono' => ($asistente['telefono'] ?? '') ?: null,
                    ]);
                }
            }

            return response()->json([
                'message' => self::TIPOS_DOCUMENTO['ACTA_REUNION_OPERATIVA']['mensaje_exito'],
                'documento' => $doc,
            ]);
        });
    }

    /**
     * Firmantes del acta por grupo, resueltos desde la base (nunca desde el formulario):
     *  - `precargado`: primera fila, solo lectura. Contacto del cliente (organizador) y usuario que registra el acta (personal).
     *  - `opciones`: personas que se pueden agregar. Contactos de la institución del expediente y personal activo del sistema.
     * Cada persona: id (cliente o usuario), nombre, cargo_entidad y teléfono.
     *
     * @return array{ORGANIZADOR: array{precargado: ?array, opciones: array}, CFCM: array{precargado: array, opciones: array}}
     */
    /** Concepto con que las notas citan un depósito: «PAGO POR 20% DE ARRENDAMIENTO DE ESPACIO», «PAGO POR GARANTÍA». */
    private function conceptoDeposito(Pago $pago, float $montoTotal): string
    {
        if (!$pago->tipoPago->cubre_precio) {
            return 'PAGO POR ' . mb_strtoupper($pago->tipoPago->nombre);
        }
        $porc = $montoTotal > 0 ? round(((float) $pago->monto_pagado / $montoTotal) * 100) : 0;

        return $porc >= 99 ? 'PAGO POR 100% DE ARRENDAMIENTO DE ESPACIO' : "PAGO POR {$porc}% DE ARRENDAMIENTO DE ESPACIO";
    }

    /** Cuenta institucional del tipo de pago: «10000041434220 – MEFP-UCPP-RECURSOS PROPIOS». */
    private function cuentaDeposito(Pago $pago): string
    {
        $cuenta = $pago->tipoPago->cuentaBancaria;

        return $cuenta ? trim("{$cuenta->numero} – {$cuenta->titular}", ' –') : '';
    }

    /**
     * Formulario del Informe de Inicio: lo fijo de su plantilla, los firmantes, los datos que salen del expediente
     * (solo lectura) y los que se escriben en el formulario (precargados o los guardados). Los del expediente se
     * recalculan hasta que el informe se firma; firmado, todo sale de su snapshot.
     */
    public function formularioInformeInicio($cotizacionId)
    {
        $cotizacion = Cotizacion::visiblePara(Auth::user())->findOrFail($cotizacionId);
        $plantilla = PlantillaDocumento::where('codigo', 'INFORME_INICIO')->first();
        $doc = $this->informeInicioDe($cotizacion);
        $snapshot = $doc?->snapshot_datos ?? [];
        $firmado = (bool) ($doc && ($doc->bloqueado || !empty($doc->pdf_firmado_path)));
        $usuarioActual = Auth::user()->load('cargo');
        $sistema = $firmado && !empty($snapshot['datos_sistema']) ? $snapshot['datos_sistema'] : $this->datosSistemaInforme($cotizacion);

        return response()->json([
            'bloqueado' => $firmado,
            'documento' => $doc,
            'plantilla' => [
                ...($plantilla?->contenido_estatico ?? []),
                'prefijo_cite' => $plantilla?->prefijo_cite,
                'formato_salida' => $plantilla?->formato_salida,
                ...($snapshot['firmantes'] ?? $this->firmantesInforme()),
            ],
            'datos_sistema' => $sistema,
            'valores_defecto' => [
                'fecha' => $doc?->fecha ? $doc->fecha->format('Y-m-d') : Carbon::today()->format('Y-m-d'),
                'cite' => $doc?->cite ?? '',
                'hoja_ruta' => $doc?->hoja_ruta ?? '',
                'moscas' => $doc?->moscas ?? User::moscas(Cargo::titular(Cargo::JEFE_UNIDAD), Cargo::titular(Cargo::ENCARGADO_COMERCIALIZACION), $usuarioActual),
            ],
        ]);
    }

    /**
     * Guarda el Informe de Inicio antes de su firma. html_canvas es el contenido del canvas sin paginar (fuente del
     * Word); la hoja (márgenes, logo, pie) se congela desde la plantilla.
     */
    public function guardarInformeInicio(Request $request, $cotizacionId)
    {
        $cotizacion = Cotizacion::findOrFail($cotizacionId);
        if ($bloqueo = $this->bloqueoEdicion($cotizacion, self::TIPOS_DOCUMENTO['INFORME_INICIO']['editable_en'])) {
            return $bloqueo;
        }

        $doc = $this->informeInicioDe($cotizacion);
        if ($doc && $doc->usuario_id && (int) $doc->usuario_id !== (int) Auth::id()) {
            return response()->json(['message' => 'Otro usuario creó este documento. Solo el usuario que lo registró puede editarlo.'], 403);
        }
        if ($doc && ($doc->bloqueado || !empty($doc->pdf_firmado_path))) {
            return response()->json(['message' => 'El Informe de Inicio ya cuenta con su versión firmada y se encuentra bloqueado.'], 422);
        }

        $validated = $request->validate([
            'fecha' => 'required|date',
            'cite' => 'required|string|max:80',
            'hoja_ruta' => 'nullable|string|max:120',
            'moscas' => 'nullable|string|max:80',
            'html_canvas' => 'required|string',
        ], self::MENSAJES_VALIDACION);

        $sistema = $this->datosSistemaInforme($cotizacion);
        if (empty($sistema['depositos'])) {
            return response()->json(['message' => 'El expediente no tiene depósitos validados para citar en el informe.'], 422);
        }

        $plantilla = PlantillaDocumento::where('codigo', 'INFORME_INICIO')->first();
        $estatico = $plantilla?->contenido_estatico ?? [];
        $texto = fn(?string $v) => $v === null ? '' : trim($v);

        $doc = CotizacionDocumento::updateOrCreate(
            ['cotizacion_id' => $cotizacion->id, 'codigo_tipo' => 'INFORME_INICIO', 'estado_id' => $cotizacion->estado_id],
            [
                'plantilla_id' => $plantilla?->id,
                'fecha' => $validated['fecha'],
                'cite' => trim($validated['cite']),
                'hoja_ruta' => $texto($validated['hoja_ruta'] ?? null) ?: null,
                'moscas' => mb_strtoupper($texto($validated['moscas'] ?? null)) ?: null,
                'snapshot_datos' => [
                    'firmantes' => $doc?->snapshot_datos['firmantes'] ?? $this->firmantesInforme(),
                    'datos_sistema' => $sistema,
                    'html_canvas' => $validated['html_canvas'],
                    // Hoja del Word (encabezado, pie y márgenes), tal como estaba la plantilla al guardar
                    'hoja' => [
                        'margenes' => $estatico['margenes'] ?? null,
                        'logo_url' => $estatico['logo_url'] ?? null,
                        'pie_logo_izquierdo_url' => $estatico['pie_logo_izquierdo_url'] ?? null,
                        'pie_logo_derecho_url' => $estatico['pie_logo_derecho_url'] ?? null,
                        'mostrar_pie_pagina' => $estatico['mostrar_pie_pagina'] ?? true,
                    ],
                ],
                'pdf_path' => null,
                'usuario_id' => Auth::id(),
            ]
        );

        return response()->json(['message' => self::TIPOS_DOCUMENTO['INFORME_INICIO']['mensaje_exito'], 'documento' => $doc]);
    }

    private function informeInicioDe(Cotizacion $cotizacion): ?CotizacionDocumento
    {
        return CotizacionDocumento::where('cotizacion_id', $cotizacion->id)->where('codigo_tipo', 'INFORME_INICIO')->first();
    }

    /** A: Jefe de la Unidad y Encargado de Comercialización (titulares vigentes); De: quien emite el informe. */
    private function firmantesInforme(): array
    {
        $cargo = fn(?User $u) => $u?->cargo ? mb_strtoupper($u->cargo->nombre) : '';
        $remitente = Auth::user()->load('cargo');

        return [
            'destinatarios' => collect([Cargo::titular(Cargo::JEFE_UNIDAD), Cargo::titular(Cargo::ENCARGADO_COMERCIALIZACION)])
                ->filter()->map(fn($u) => ['nombre' => $u->name, 'cargo' => $cargo($u)])->values()->all(),
            'remitente_nombre' => $remitente->name,
            'remitente_cargo' => $cargo($remitente),
        ];
    }

    /**
     * Datos del Informe de Inicio que salen del expediente: solicitud y nota de respuesta, depósitos validados
     * (de todas las etapas), montos en letras, cuentas de los tipos de pago y horarios del Acta.
     */
    private function datosSistemaInforme(Cotizacion $cotizacion): array
    {
        $cotizacion->loadMissing(['tarifas.espacio', 'clientes.institucion', 'documentos.plantilla', 'documentos.acta.condiciones', 'verificacionHabilitacion']);
        Carbon::setLocale('es');
        $fechaLarga = fn($f) => $f ? Carbon::parse($f)->translatedFormat('j \d\e F \d\e Y') : '';
        $monto = fn(float $m) => number_format($m, 2, ',', '.');

        $ini = Carbon::parse($cotizacion->fecha_ini);
        $fin = Carbon::parse($cotizacion->fecha_fin ?: $cotizacion->fecha_ini);
        $fechasEvento = $ini->isSameDay($fin)
            ? $fechaLarga($ini)
            : 'del ' . $ini->translatedFormat('j') . ($ini->isSameMonth($fin) ? '' : ' de ' . $ini->translatedFormat('F')) . ' al ' . $fechaLarga($fin);

        $respuesta = $cotizacion->documentos->firstWhere('codigo_tipo', 'RESPUESTA_ARRENDAMIENTO');
        $acta = $cotizacion->documentos->firstWhere('codigo_tipo', 'ACTA_REUNION_OPERATIVA');
        $contacto = $cotizacion->clientes->firstWhere('tipo_cliente_id', 2) ?: $cotizacion->clientes->first();
        $arrendatario = $this->resolverSujetoJuridico($cotizacion)['cliente'] ?? null;

        $pagos = Pago::with('tipoPago.cuentaBancaria')
            ->where('cotizacion_id', $cotizacion->id)
            ->where('estado_id', EstadoPago::id(EstadoPago::VERIFICADO))
            ->orderBy('fecha_deposito')->orderBy('id')
            ->get();
        $arrendamiento = $pagos->filter(fn($p) => $p->tipoPago->cubre_precio);
        $garantia = $pagos->reject(fn($p) => $p->tipoPago->cubre_precio);
        $montoTotal = (float) $cotizacion->monto_total;
        $montoPagado = (float) $arrendamiento->sum('monto_pagado');
        $montoGarantia = (float) $garantia->sum('monto_pagado');
        $tipoArrendamiento = TipoPago::with('cuentaBancaria')->where('activo', true)->where('cubre_precio', true)->orderBy('orden')->first();
        $tipoGarantia = TipoPago::with('cuentaBancaria')->where('activo', true)->where('cubre_precio', false)->orderBy('orden')->first();

        // Horarios del Acta por el código de cada actividad
        $condiciones = $acta?->acta?->condiciones?->keyBy('codigo') ?? collect();
        $hora = fn($h) => $h ? substr($h, 0, 5) : '';
        $fechaCondicion = function ($c) {
            if (!$c?->fecha_desde) {
                return '';
            }
            $desde = Carbon::parse($c->fecha_desde)->format('d/m/Y');

            return $c->fecha_hasta && !Carbon::parse($c->fecha_hasta)->isSameDay(Carbon::parse($c->fecha_desde))
                ? $desde . ' al ' . Carbon::parse($c->fecha_hasta)->format('d/m/Y')
                : $desde;
        };
        $rango = fn($c) => $c ? trim($fechaCondicion($c) . ' de Hrs. ' . $hora($c->hora_inicio) . ' a Hrs. ' . $hora($c->hora_conclusion)) : '';
        $momento = fn($c) => $c ? trim($fechaCondicion($c) . ' Hrs. ' . $hora($c->hora_inicio)) : '';
        $condicion = fn(string $clave) => $condiciones->get(self::CONDICIONES_INFORME[$clave]);

        return [
            'codigo_cotizacion' => $cotizacion->codigo,
            'evento_nombre' => $cotizacion->nombre_evento ?: ($cotizacion->descripcion ?: ''),
            'fechas_evento_texto' => $fechasEvento,
            'espacios_texto' => $cotizacion->tarifas->map(fn($t) => $t->espacio?->nombre)->filter()->unique()->implode(', '),
            'fecha_solicitud_texto' => $fechaLarga($cotizacion->verificacionHabilitacion?->fecha_solicitud),
            'solicitante' => $contacto?->nombre ?? '',
            'arrendatario_nombre' => mb_strtoupper($arrendatario?->nombre ?? ''),
            'arrendatario_ci' => (string) ($arrendatario?->ci_nit ?? ''),
            'contacto_nombre' => mb_strtoupper($contacto?->nombre ?? ''),
            'contacto_celular' => (string) ($contacto?->telefono ?? ''),
            'cite_respuesta' => $respuesta ? preg_replace('/\s+/', ' ', trim(($respuesta->plantilla?->prefijo_cite ?? '') . ' ' . $respuesta->cite . '/' . $respuesta->fecha?->format('Y'))) : '',
            'fecha_respuesta_texto' => $fechaLarga($respuesta?->fecha),
            'monto_total' => $monto($montoTotal),
            'monto_total_literal' => NumeroLiteral::bolivianos($montoTotal),
            'monto_pagado' => $monto($montoPagado),
            'monto_pagado_literal' => NumeroLiteral::bolivianos($montoPagado),
            'porcentaje_pagado' => $montoTotal > 0 ? (string) round($montoPagado / $montoTotal * 100) : '0',
            'fecha_deposito_texto' => $fechaLarga($arrendamiento->max('fecha_deposito')),
            'monto_garantia' => $monto($montoGarantia),
            'monto_garantia_literal' => NumeroLiteral::bolivianos($montoGarantia),
            'porcentaje_garantia' => $tipoGarantia ? rtrim(rtrim(number_format((float) $tipoGarantia->porcentaje_requerido, 2, '.', ''), '0'), '.') : '',
            'cuenta_garantia_numero' => $tipoGarantia?->cuentaBancaria?->numero ?? '',
            'cuenta_garantia_titular' => $tipoGarantia?->cuentaBancaria?->titular ?? '',
            'cuenta_arrendamiento_numero' => $tipoArrendamiento?->cuentaBancaria?->numero ?? '',
            'cuenta_arrendamiento_titular' => $tipoArrendamiento?->cuentaBancaria?->titular ?? '',
            'fecha_acta_texto' => $fechaLarga($acta?->fecha),
            'hora_evento_inicio' => $hora($condicion('evento')?->hora_inicio),
            'hora_evento_fin' => $hora($condicion('evento')?->hora_conclusion),
            'entrega_texto' => $momento($condicion('entrega')),
            'montaje_texto' => $rango($condicion('montaje')),
            'desmontaje_texto' => $rango($condicion('desmontaje')),
            'devolucion_texto' => $momento($condicion('devolucion')),
            'depositos' => $pagos->map(fn($p) => [
                'cuenta' => $this->cuentaDeposito($p),
                'concepto' => $this->conceptoDeposito($p, $montoTotal),
                'fecha' => $p->fecha_deposito ? Carbon::parse($p->fecha_deposito)->format('d/m/Y') : '',
                'comprobante' => (string) ($p->nro_comprobante ?? ''),
                'monto' => $monto((float) $p->monto_pagado),
            ])->values()->all(),
        ];
    }

    private function firmantesActa(Cotizacion $cotizacion): array
    {
        $cotizacion->loadMissing('clientes.institucion');
        $sujeto = $this->resolverSujetoJuridico($cotizacion);
        $entidad = $sujeto['es_institucion'] ? $sujeto['solicitante_nombre'] : '';
        $contacto = $cotizacion->clientes->firstWhere('tipo_cliente_id', 2) ?: $cotizacion->clientes->first();
        $autor = Auth::user();

        $deCliente = fn(Cliente $c) => ['id' => $c->id, 'nombre' => $c->nombre, 'cargo_entidad' => $entidad, 'telefono' => $c->telefono ?? ''];
        $deUsuario = fn(User $u) => ['id' => $u->id, 'nombre' => $u->name, 'cargo_entidad' => $u->cargo?->nombre ?? '', 'telefono' => $u->telefono ?? ''];

        $contactos = $sujeto['es_institucion'] ? $sujeto['cliente']->contactos()->orderBy('nombre')->get() : collect();
        $personal = User::with('cargo')->where('activo', true)->orderBy('name')->get();

        return [
            ActaAsistente::ORGANIZADOR => [
                'precargado' => $contacto?->nombre ? $deCliente($contacto) : null,
                'opciones' => $contactos->reject(fn($c) => $c->id === $contacto?->id)->map($deCliente)->values()->all(),
            ],
            ActaAsistente::CFCM => [
                'precargado' => $deUsuario($autor->loadMissing('cargo')),
                'opciones' => $personal->reject(fn($u) => $u->id === $autor->id)->map($deUsuario)->values()->all(),
            ],
        ];
    }

    /**
     * Cada documento se registra, modifica y firma solo en el estado al que pertenece (por defecto Cotización),
     * y únicamente por el ejecutivo propietario del expediente.
     * Ningún rol (incluido Administrador) puede alterar archivos de un expediente ajeno.
     */
    /**
     * Depósitos que remite la nota de factura de la etapa actual: los registrados en esta etapa, sin rechazar,
     * aún sin nota o ya ligados a la de esta etapa (al editarla antes de firmar).
     */
    private function depositosPorFacturar(Cotizacion $cotizacion): \Illuminate\Support\Collection
    {
        $nota = $cotizacion->emisionFacturaDe();

        return Pago::with(['tipoPago.cuentaBancaria', 'banco'])
            ->where('cotizacion_id', $cotizacion->id)
            ->where('etapa_id', $cotizacion->estado_id)
            ->where('estado_id', '!=', EstadoPago::id(EstadoPago::RECHAZADO))
            ->where(fn($q) => $q->whereNull('emision_factura_id')->when($nota, fn($q) => $q->orWhere('emision_factura_id', $nota->id)))
            ->orderBy('id')
            ->get();
    }

    private function bloqueoEdicion(Cotizacion $cotizacion, string|array $estadoEditable = Estado::COTIZACION): ?JsonResponse
    {
        if (!Cotizacion::visiblePara(Auth::user())->whereKey($cotizacion->id)->exists()) {
            abort(403, 'No tiene acceso a esta cotización.');
        }

        $etapas = (array) $estadoEditable;
        if (!$cotizacion->estaEnAlguno($etapas)) {
            return response()->json([
                'message' => 'Este documento solo puede registrarse o modificarse en la etapa '
                    . collect($etapas)->map(fn($e) => Estado::porCodigo($e)->nombre)->join(', ', ' o ') . '.',
            ], 422);
        }

        if (!$cotizacion->esPropietario(Auth::user())) {
            return response()->json([
                'message' => 'Solo el ejecutivo que creó la cotización puede registrar o modificar sus documentos.',
            ], 403);
        }

        return null;
    }
}
