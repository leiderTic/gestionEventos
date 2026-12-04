<?php

namespace App\Http\Controllers;

use App\Models\Cotizacion;
use App\Models\CotizacionDocumento;
use App\Models\PlantillaDocumento;
use App\Models\NaturalezaJuridica;
use App\Models\VerificacionHabilitacion;
use App\Models\DocumentoLegalCotizacion;
use App\Models\RequisitoLegalNaturaleza;
use Illuminate\Support\Facades\DB;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Storage;
use Barryvdh\DomPDF\Facade\Pdf;
use Carbon\Carbon;
use SimpleSoftwareIO\QrCode\Facades\QrCode;

class DocumentoCotizacionController extends Controller
{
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
        'EMISION_FACTURA' => [
            'vista' => 'documentos.documento_generico',
            'prefijo_archivo' => 'emision_factura',
            'mensaje_exito' => 'Nota Interna de Emisión de Factura generada exitosamente.',
            'qr_titulo' => 'SOLICITUD DE EMISION DE FACTURA',
        ],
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
            default => abort(404, 'Tipo de documento no soportado.'),
        };
    }

    /**
     * Convierte los días de plazo configurados en el tipo de evento a su formato literal institucional.
     */
    private function resolverPlazoEvento(Cotizacion $cotizacion): array
    {
        $dias = (int) ($cotizacion->evento?->plazo_formalizacion_dias ?: 5);
        $palabras = [
            1 => 'un (1) día hábil',
            2 => 'dos (2) días hábiles',
            3 => 'tres (3) días hábiles',
            4 => 'cuatro (4) días hábiles',
            5 => 'cinco (5) días hábiles',
            6 => 'seis (6) días hábiles',
            7 => 'siete (7) días hábiles',
            10 => 'diez (10) días hábiles',
            15 => 'quince (15) días hábiles',
        ];
        $literal = $palabras[$dias] ?? "{$dias} días hábiles";
        return ['dias' => $dias, 'literal' => $literal];
    }

    /**
     * Resuelve los requisitos legales desde la tabla normalizada naturalezas_juridicas (con fallback al JSON de plantilla).
     */
    private function resolverRequisitosPorNaturaleza(?string $nombreNaturaleza, ?int $naturalezaId, array $todosRequisitosPlantilla): ?array
    {
        $natModel = null;
        if ($naturalezaId) {
            $natModel = NaturalezaJuridica::find($naturalezaId);
        } elseif ($nombreNaturaleza) {
            $natModel = NaturalezaJuridica::where('nombre', $nombreNaturaleza)->first();
        }

        if ($natModel) {
            return [
                'titulo' => $natModel->titulo_documento,
                'inciso' => $natModel->inciso,
                'requisitos' => $natModel->requisitos ?? [],
            ];
        }

        if ($nombreNaturaleza && isset($todosRequisitosPlantilla[$nombreNaturaleza])) {
            return $todosRequisitosPlantilla[$nombreNaturaleza];
        }

        return null;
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

        // 4. Parámetros por defecto de la plantilla
        $params = $plantilla ? ($plantilla->parametros_default ?? []) : [];
        $plazoEvento = $this->resolverPlazoEvento($cotizacion);
        $prefijoCite = $plantilla ? $plantilla->prefijo_cite : 'MEFP/UCPP/ UCFCM/NE N°';

        // 5. Documento previamente guardado (si existe)
        $docExistente = CotizacionDocumento::where('cotizacion_id', $cotizacionId)
            ->where('codigo_tipo', $codigoTipo)
            ->latest()
            ->first();

        $snapshot = $docExistente ? ($docExistente->snapshot_datos ?? []) : [];

        return response()->json([
            'cotizacion' => [
                'id' => $cotizacion->id,
                'codigo' => $cotizacion->codigo,
                'evento_nombre' => $cotizacion->nombre_evento ?: ($cotizacion->descripcion ?: ($cotizacion->evento ? $cotizacion->evento->descripcion : 'EVENTO')),
            ],
            'valores_defecto' => [
                'fecha' => $docExistente ? $docExistente->fecha->format('Y-m-d') : Carbon::today()->format('Y-m-d'),
                'cite' => $docExistente ? $docExistente->cite : '',
                'del' => $docExistente ? ($docExistente->del ? Carbon::parse($docExistente->del)->format('Y-m-d') : '') : '',
                'plazo' => $docExistente ? $docExistente->plazo : $plazoEvento['literal'],
                'plazo_dias_evento' => $plazoEvento['dias'],
                'telefono' => $docExistente ? $docExistente->telefono : ($params['telefono'] ?? '77240445'),
                'correo_electronico' => $docExistente ? $docExistente->correo_electronico : ($params['correo_electronico'] ?? 'heidy.burgoa@economiayfinanzas.gob.bo'),
                'hoja_ruta' => $docExistente ? $docExistente->hoja_ruta : '',
                'moscas' => $docExistente ? $docExistente->moscas : ($params['moscas'] ?? 'RMRR/JLJC/HABB'),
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
                'cuenta_anticipo_banco' => $params['cuenta_anticipo_banco'] ?? ($params['cuenta_pago_banco'] ?? 'Banco Unión S.A.'),
                'cuenta_anticipo_numero' => $params['cuenta_anticipo_numero'] ?? ($params['cuenta_pago_numero'] ?? '10000041434220'),
                'cuenta_anticipo_titular' => $params['cuenta_anticipo_titular'] ?? ($params['cuenta_pago_titular'] ?? 'MEFP-UCPP-RECURSOS PROPIOS'),
                'plazo_saldo' => $params['plazo_saldo'] ?? 'hasta diez (10) días calendario',
                'porcentaje_anticipo' => $params['porcentaje_anticipo'] ?? 20,
                'porcentaje_saldo' => $params['porcentaje_saldo'] ?? 80,
                'porcentaje_garantia' => $params['porcentaje_garantia'] ?? ($codigoTipo === 'RESPUESTA_SERVICIOS_ADICIONALES' ? 10 : 20),
                'cuenta_garantia_banco' => $params['cuenta_garantia_banco'] ?? 'Banco Unión S.A.',
                'cuenta_garantia_numero' => $params['cuenta_garantia_numero'] ?? '10000041433686',
                'cuenta_garantia_titular' => $params['cuenta_garantia_titular'] ?? 'MEFP-UCPP-FONDO ROTATIVO',
                'logo_url' => $estatico['logo_url'] ?? '/image/plantilla/logo-ucpp.jpg',
                'fondo_agua_url' => $estatico['fondo_agua_url'] ?? '/image/plantilla/fondo-agua.png',
                'fondo_agua_opacidad' => $estatico['fondo_agua_opacidad'] ?? 25,
                'mostrar_fondo_agua' => $estatico['mostrar_fondo_agua'] ?? true,
            ],
            'documento_guardado' => $docExistente ? [
                'id' => $docExistente->id,
                'pdf_url' => $docExistente->pdf_path ? Storage::url($docExistente->pdf_path) : null,
                'pdf_firmado_url' => $docExistente->pdf_firmado_path ? Storage::url($docExistente->pdf_firmado_path) : null,
                'bloqueado' => (bool) $docExistente->bloqueado,
                'fecha_firma' => $docExistente->fecha_firma ? $docExistente->fecha_firma->format('d/m/Y H:i') : null,
                'created_at' => $docExistente->created_at->format('d/m/Y H:i'),
            ] : null,
            'naturaleza_juridica_cliente' => $institucion?->naturaleza_juridica ?: ($contacto?->naturaleza_juridica ?: ($primerCliente?->naturaleza_juridica ?? null)),
            'requisitos_filtrados' => (($institucion?->naturaleza_juridica ?: ($contacto?->naturaleza_juridica ?: ($primerCliente?->naturaleza_juridica ?? null))) && isset(($plantilla->contenido_estatico['requisitos_legales_por_naturaleza'] ?? [])[$institucion?->naturaleza_juridica ?: ($contacto?->naturaleza_juridica ?: ($primerCliente?->naturaleza_juridica ?? null))]))
                ? ($plantilla->contenido_estatico['requisitos_legales_por_naturaleza'][$institucion?->naturaleza_juridica ?: ($contacto?->naturaleza_juridica ?: ($primerCliente?->naturaleza_juridica ?? null))])
                : null,
            'todos_requisitos' => $plantilla?->contenido_estatico['requisitos_legales_por_naturaleza'] ?? [],
        ]);
    }

    /**
     * Alias retrocompatible para Respuesta Arrendamiento.
     */
    public function formularioRespuestaArrendamiento($cotizacionId)
    {
        return $this->formularioPorTipo($cotizacionId, 'RESPUESTA_ARRENDAMIENTO');
    }

    /**
     * Construye los datos necesarios para renderizar la vista Blade del documento.
     */
    private function prepararDatosDocumento(Request $request, Cotizacion $cotizacion, string $codigoTipo = 'RESPUESTA_ARRENDAMIENTO')
    {
        $plantilla = PlantillaDocumento::where('codigo', $codigoTipo)->first();
        $params = $plantilla ? ($plantilla->parametros_default ?? []) : [];
        $plazoEvento = $this->resolverPlazoEvento($cotizacion);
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

        $defaultGarantia = $codigoTipo === 'RESPUESTA_SERVICIOS_ADICIONALES' ? 10 : 20;

        $institucion = $cotizacion->clientes->firstWhere('tipo_cliente_id', 1);
        $contacto = $cotizacion->clientes->firstWhere('tipo_cliente_id', 2);
        $primerCliente = $cotizacion->clientes->first();
        $clienteRef = $institucion ?: ($contacto ?: $primerCliente);
        $clienteNaturaleza = $clienteRef?->naturalezaJuridicaCatalogo?->nombre ?: ($clienteRef?->naturaleza_juridica ?? null);
        $clienteNaturalezaId = $clienteRef?->naturaleza_juridica_id;

        $todosRequisitos = $estatico['requisitos_legales_por_naturaleza'] ?? [];
        $requisitosFiltrados = $this->resolverRequisitosPorNaturaleza($clienteNaturaleza, $clienteNaturalezaId, $todosRequisitos);
        $plazoEvento = $this->resolverPlazoEvento($cotizacion);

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
            'porcentaje_anticipo' => $params['porcentaje_anticipo'] ?? 20,
            'cuenta_anticipo_banco' => $params['cuenta_anticipo_banco'] ?? ($params['cuenta_pago_banco'] ?? 'Banco Unión S.A.'),
            'cuenta_anticipo_numero' => $params['cuenta_anticipo_numero'] ?? ($params['cuenta_pago_numero'] ?? '10000041434220'),
            'cuenta_anticipo_titular' => $params['cuenta_anticipo_titular'] ?? ($params['cuenta_pago_titular'] ?? 'MEFP-UCPP-RECURSOS PROPIOS'),
            'plazo_saldo' => $params['plazo_saldo'] ?? 'hasta diez (10) días calendario',
            'porcentaje_saldo' => $params['porcentaje_saldo'] ?? 80,
            'porcentaje_garantia' => $params['porcentaje_garantia'] ?? $defaultGarantia,
            'cuenta_garantia_banco' => $params['cuenta_garantia_banco'] ?? 'Banco Unión S.A.',
            'cuenta_garantia_numero' => $params['cuenta_garantia_numero'] ?? '10000041433686',
            'cuenta_garantia_titular' => $params['cuenta_garantia_titular'] ?? 'MEFP-UCPP-FONDO ROTATIVO',
            'telefono' => $request->input('telefono', $params['telefono'] ?? '77240445'),
            'correo_electronico' => $request->input('correo_electronico', $params['correo_electronico'] ?? 'heidy.burgoa@economiayfinanzas.gob.bo'),
            'hoja_ruta' => $request->input('hoja_ruta'),
            'moscas' => $request->input('moscas'),
            'qr_base64' => $qrBase64,
            'naturaleza_juridica_cliente' => $clienteNaturaleza,
            'requisitos_filtrados' => $requisitosFiltrados,
            'todos_requisitos' => $todosRequisitos,
            'contenido_estatico' => $estatico,
            ...$estatico,
        ];
    }

    /**
     * Reglas de validación para la nota de respuesta a cotización.
     */
    private function reglasValidacionRespuesta(): array
    {
        return [
            'fecha' => 'required|date',
            'cite' => 'required|string|max:50',
            'plazo' => 'required|string|max:100',
            'destinatario_nombre' => 'required|string',
            'destinatario_cargo_institucion' => 'required|string',
            'telefono' => 'nullable|string|max:50',
            'correo_electronico' => 'nullable|email|max:100',
            'hoja_ruta' => 'nullable|string|max:100',
            'moscas' => 'nullable|string|max:100',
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
     * Vista previa en PDF por tipo de documento (stream sin guardar en disco).
     */
    public function previewPorTipo(Request $request, $cotizacionId, string $tipo)
    {
        $codigoTipo = $this->resolverCodigoTipo($tipo);
        $config = self::TIPOS_DOCUMENTO[$codigoTipo];

        $request->validate($this->reglasValidacionRespuesta());

        $cotizacion = Cotizacion::with(['evento', 'tarifas.espacio', 'servicios'])->findOrFail($cotizacionId);
        $data = $this->prepararDatosDocumento($request, $cotizacion, $codigoTipo);

        $pdf = $this->crearInstanciaPdf($config['vista'], $data);

        return $pdf->stream("preview_{$config['prefijo_archivo']}_{$cotizacion->id}.pdf");
    }

    /**
     * Alias retrocompatible para preview de Arrendamiento.
     */
    public function previewRespuestaArrendamiento(Request $request, $cotizacionId)
    {
        return $this->previewPorTipo($request, $cotizacionId, 'RESPUESTA_ARRENDAMIENTO');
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
        if ((int) $cotizacion->paso >= 2) {
            return response()->json([
                'message' => 'Los documentos del Paso 1 están bloqueados porque el expediente ya fue enviado al siguiente paso.',
            ], 422);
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

        $request->validate($this->reglasValidacionRespuesta());
        $plantilla = PlantillaDocumento::where('codigo', $codigoTipo)->first();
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
                'telefono' => $request->input('telefono'),
                'correo_electronico' => $request->input('correo_electronico'),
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
        if ((int) $cotizacion->paso >= 2) {
            return response()->json([
                'message' => 'Los documentos del Paso 1 están bloqueados porque el expediente ya fue enviado al siguiente paso.',
            ], 422);
        }

        $request->validate([
            'pdf_firmado' => 'required|file|mimes:pdf|max:10240',
        ]);

        $doc = CotizacionDocumento::where('cotizacion_id', $cotizacionId)
            ->where('codigo_tipo', $codigoTipo)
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
        $citeLimpio = preg_replace('/[^A-Za-z0-9_-]/', '_', $doc->cite ?? 'SN');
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

        return response()->json([
            'message' => 'Documento firmado adjuntado con éxito. La edición de esta nota ha quedado bloqueada.',
            'documento' => $doc,
            'pdf_firmado_url' => Storage::url($filePath),
        ]);
    }

    /**
     * Alias retrocompatible para guardar Arrendamiento.
     */
    public function guardarRespuestaArrendamiento(Request $request, $cotizacionId)
    {
        return $this->guardarPorTipo($request, $cotizacionId, 'RESPUESTA_ARRENDAMIENTO');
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
        $citeLimpio = preg_replace('/[^A-Za-z0-9_-]/', '_', $documento->cite ?? 'SN');

        if (!empty($data['html_canvas'])) {
            $pdf = PlantillaDocumentoController::construirPdfDesdeHtml($data['html_canvas'], "{$config['prefijo_archivo']}_{$citeLimpio}");
            return $pdf->stream("{$config['prefijo_archivo']}_{$citeLimpio}.pdf");
        }

        $pdf = $this->crearInstanciaPdf($config['vista'], $data);

        return $pdf->stream("{$config['prefijo_archivo']}_{$citeLimpio}.pdf");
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

        $criteriosPlantilla = $estatico['criterios_verificacion'] ?? [
            'Existe disponibilidad de espacios en las fechas requeridas.',
            'Existen deudas y/o compromisos pendientes con la UCPP a nombre del solicitante o por la denominación del evento que se pretende realizar.',
            'El evento y/o el solicitante se encuentra inhabilitado para la realización de eventos en el Campo Ferial Chuquiago Marka.',
            'La naturaleza del evento es compatible con la funcionalidad, imagen y estándares de preservación del Campo Ferial Chuquiago Marka.',
        ];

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
                'resultado' => $verifExistente?->resultado ?? null,
                'justificacion' => $verifExistente?->justificacion ?? '',
            ],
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

        if ((int) $cotizacion->paso >= 2) {
            return response()->json([
                'message' => 'Los documentos del Paso 1 están bloqueados porque el expediente ya fue enviado al siguiente paso.',
            ], 422);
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
            'resultado' => 'required|in:HABILITADO,INHABILITADO,OBSERVADO',
            'justificacion' => 'required_if:resultado,INHABILITADO,OBSERVADO|nullable|string|max:4000',
            'html_canvas' => 'nullable|string',
        ], [
            'criterios_respuestas.*.respuesta.required' => 'Debe marcar Sí o No en todos los criterios de verificación.',
            'resultado.required' => 'Debe seleccionar el resultado de la verificación.',
            'justificacion.required_if' => 'La justificación / observaciones es obligatoria cuando el resultado es INHABILITADO u OBSERVADO.',
        ]);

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
            'resultado' => $validated['resultado'],
            'justificacion' => isset($validated['justificacion']) ? trim($validated['justificacion']) : '',
            'plantilla_estatico' => $estatico,
            'html_canvas' => $validated['html_canvas'] ?? null,
        ];

        $result = DB::transaction(function () use ($cotizacion, $plantilla, $validated, $snapshot, $representanteBd, $nitCiBd, $telefonoBd) {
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
                    'resultado' => $validated['resultado'],
                    'justificacion' => isset($validated['justificacion']) ? trim($validated['justificacion']) : null,
                    'bloqueado' => false,
                ]
            );

            return ['verificacion' => $verificacion->load('usuario'), 'documento' => $doc];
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
        $cotizacion->loadMissing([
            'clientes.institucion.naturalezaJuridicaCatalogo',
            'clientes.naturalezaJuridicaCatalogo',
        ]);

        $institucionDirecta = $cotizacion->clientes->firstWhere('tipo_cliente_id', 1);
        $contacto = $cotizacion->clientes->firstWhere('tipo_cliente_id', 2);
        $primerCliente = $cotizacion->clientes->first();

        $institucion = $institucionDirecta ?: $contacto?->institucion;

        if ($institucion) {
            $natObj = $institucion->naturalezaJuridicaCatalogo;
            if (!$natObj && !empty($institucion->naturaleza_juridica)) {
                $natObj = NaturalezaJuridica::where('nombre', $institucion->naturaleza_juridica)->first();
            }
            return [
                'es_institucion' => true,
                'solicitante_tipo' => 'INSTITUCION',
                'solicitante_nombre' => $institucion->nombre,
                'cliente' => $institucion,
                'naturaleza' => $natObj,
                'naturaleza_nombre' => $natObj?->nombre ?: ($institucion->naturaleza_juridica ?? null),
            ];
        }

        $persona = $contacto ?: $primerCliente;
        $natObj = $persona?->naturalezaJuridicaCatalogo;
        if (!$natObj && !empty($persona?->naturaleza_juridica)) {
            $natObj = NaturalezaJuridica::where('nombre', $persona->naturaleza_juridica)->first();
        }
        if (!$natObj) {
            $natObj = NaturalezaJuridica::where('codigo', 'PERSONA_NATURAL')->first();
        }

        return [
            'es_institucion' => false,
            'solicitante_tipo' => 'PERSONA',
            'solicitante_nombre' => $persona?->nombre ?? 'Solicitante',
            'cliente' => $persona,
            'naturaleza' => $natObj,
            'naturaleza_nombre' => $natObj?->nombre ?: ($persona?->naturaleza_juridica ?? 'Persona Natural'),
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
            'naturaleza_juridica' => $sujeto['naturaleza_nombre'] ?? 'General',
            'titulo_requisitos' => $naturalezaObj?->titulo_documento ?: 'Documentación Legal Requerida',
            'requisitos' => $requisitosLista,
            'subidos' => $cotizacion->documentosLegales
                ->filter(fn($d) => (int) $cotizacion->paso >= 2 || (int) $d->user_id === (int) Auth::id())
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

        if ((int) $cotizacion->paso >= 2) {
            return response()->json([
                'message' => 'Los documentos del Paso 1 están bloqueados porque el expediente ya fue enviado al siguiente paso.',
            ], 422);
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
        if ((int) $cotizacion->paso >= 2) {
            return response()->json([
                'message' => 'Los documentos del Paso 1 están bloqueados porque el expediente ya fue enviado al siguiente paso.',
            ], 422);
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
            'pagos.banco',
            'clientes.institucion',
        ])->findOrFail($cotizacionId);

        $plantilla = PlantillaDocumento::where('codigo', 'EMISION_FACTURA')->first();
        $params = $plantilla?->parametros_default ?? [];
        $estatico = $plantilla?->contenido_estatico ?? [];
        $sujeto = $this->resolverSujetoJuridico($cotizacion);

        $docExistente = CotizacionDocumento::where('cotizacion_id', $cotizacion->id)
            ->where('codigo_tipo', 'EMISION_FACTURA')
            ->latest()
            ->first();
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
        foreach ($cotizacion->pagos as $idx => $pago) {
            $tipo = strtoupper($pago->tipo_pago ?? 'ANTICIPO');
            $montoNum = (float) $pago->monto_pagado;
            $esGarantia = $tipo === 'GARANTIA';
            if (!$esGarantia) {
                $montoFacturable += $montoNum;
            }
            $porc = $montoTotal > 0 ? round(($montoNum / $montoTotal) * 100) : 0;
            $conceptoDefault = $esGarantia
                ? 'PAGO POR GARANTÍA'
                : ($porc >= 99 ? 'PAGO POR 100% DE ARRENDAMIENTO DE ESPACIO' : "PAGO POR {$porc}% DE ARRENDAMIENTO DE ESPACIO");

            $bancoCuenta = $esGarantia
                ? '10000041433686 – MEFP-UCPP-FONDO ROTATIVO'
                : '10000041434220 – MEFP-UCPP-RECURSOS PROPIOS';

            $depositosDefault[] = [
                'numero' => $idx + 1,
                'tipo_pago' => $tipo,
                'banco_cuenta' => $bancoCuenta,
                'concepto' => $conceptoDefault,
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
        $usuarioActual = Auth::user();

        return response()->json([
            'bloqueado' => (bool) ($docExistente && ($docExistente->bloqueado || !empty($docExistente->pdf_firmado_path))),
            'documento' => $docExistente,
            'plantilla' => [
                'prefijo_cite' => $plantilla?->prefijo_cite ?: 'MEFP/UCPP/UCFCM/NI Nº',
                'titulo_superior' => $estatico['titulo_superior'] ?? 'UNIDAD DE COORDINACIÓN DE PROGRAMAS Y PROYECTOS',
                'subtitulo_documento' => $estatico['subtitulo_documento'] ?? 'NOTA INTERNA',
                'referencia_titulo' => $estatico['referencia_titulo'] ?? 'REMISIÓN DE DEPÓSITO Y SOLICITUD DE EMISIÓN DE FACTURA',
                'parrafo_intro' => $estatico['parrafo_intro'] ?? '',
                'parrafo_factura' => $estatico['parrafo_factura'] ?? '',
                'formula_cierre' => $estatico['formula_cierre'] ?? 'Es cuanto se informa para fines consiguientes.',
                'destinatario_nombre' => $params['destinatario_nombre'] ?? 'Humberto Nina Apaza',
                'destinatario_cargo_institucion' => $params['destinatario_cargo_institucion'] ?? 'JEFE DE LA UNIDAD ADMINISTRATIVA FINANCIERA',
                'via_personas' => $params['via_personas'] ?? [],
                'remitente_cargo' => $params['remitente_cargo'] ?? 'PROFESIONAL EN COMERCIALIZACIÓN Y VENTAS',
                'adjuntos' => $params['adjuntos'] ?? 'Adj. Boucher de Deposito Bancario',
                'copia' => $params['copia'] ?? 'CC: Arch',
                'logo_url' => $estatico['logo_url'] ?? '/image/plantilla/logo-ucpp-oficial.png',
                'fondo_agua_url' => $estatico['fondo_agua_url'] ?? '/image/plantilla/fondo-agua.png',
                'fondo_agua_opacidad' => $estatico['fondo_agua_opacidad'] ?? 25,
                'mostrar_fondo_agua' => $estatico['mostrar_fondo_agua'] ?? true,
            ],
            'valores_defecto' => [
                'fecha' => $docExistente?->fecha ? $docExistente->fecha->format('Y-m-d') : Carbon::today()->format('Y-m-d'),
                'cite' => $docExistente?->cite ?? '',
                'hoja_ruta' => $docExistente?->hoja_ruta ?? ($params['hoja_ruta'] ?? ''),
                'moscas' => $docExistente?->moscas ?? ($params['moscas'] ?? 'HNA/RMRR/JLJC/HABB'),
                'remitente_nombre' => $snapshot['remitente_nombre'] ?? ($usuarioActual?->name ?? 'Usuario'),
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
     * Guarda / actualiza la Nota Interna de Emisión de Factura antes de su firma.
     */
    public function guardarEmisionFactura(Request $request, $cotizacionId)
    {
        $cotizacion = Cotizacion::findOrFail($cotizacionId);

        if ((int) $cotizacion->paso >= 2) {
            return response()->json([
                'message' => 'Los documentos del Paso 1 están bloqueados porque el expediente ya fue enviado al siguiente paso.',
            ], 422);
        }

        $docExistente = CotizacionDocumento::where('cotizacion_id', $cotizacion->id)
            ->where('codigo_tipo', 'EMISION_FACTURA')
            ->first();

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
            'contacto_entrega_nombre' => 'required|string|max:200',
            'contacto_entrega_telefono' => 'nullable|string|max:60',
            'html_canvas' => 'nullable|string',
        ]);

        $plantilla = PlantillaDocumento::where('codigo', 'EMISION_FACTURA')->first();

        $doc = CotizacionDocumento::updateOrCreate(
            [
                'cotizacion_id' => $cotizacion->id,
                'codigo_tipo' => 'EMISION_FACTURA',
            ],
            [
                'plantilla_id' => $plantilla?->id,
                'fecha' => $validated['fecha'],
                'cite' => trim($validated['cite']),
                'hoja_ruta' => isset($validated['hoja_ruta']) ? trim($validated['hoja_ruta']) : null,
                'moscas' => isset($validated['moscas']) ? mb_strtoupper(trim($validated['moscas'])) : null,
                'snapshot_datos' => [
                    'remitente_nombre' => Auth::user()?->name ?? 'Usuario',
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

        return response()->json([
            'message' => 'Nota Interna de Emisión de Factura guardada exitosamente.',
            'documento' => $doc,
        ]);
    }
}
