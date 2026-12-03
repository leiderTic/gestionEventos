<?php

namespace App\Http\Controllers;

use App\Models\PlantillaDocumento;
use Barryvdh\DomPDF\Facade\Pdf;
use Carbon\Carbon;
use Illuminate\Http\Request;
use SimpleSoftwareIO\QrCode\Facades\QrCode;

class PlantillaDocumentoController extends Controller
{
    /**
     * Listado de todas las plantillas base de documentos con conteo de documentos oficiales emitidos.
     */
    public function index()
    {
        $plantillas = PlantillaDocumento::withCount('documentos')
            ->orderBy('id', 'asc')
            ->get();

        return response()->json($plantillas);
    }

    /**
     * Muestra una plantilla específica.
     */
    public function show(string $id)
    {
        $plantilla = PlantillaDocumento::withCount('documentos')->findOrFail($id);
        return response()->json($plantilla);
    }

    /**
     * Actualiza una plantilla base de documento existente.
     */
    public function update(Request $request, string $id)
    {
        $plantilla = PlantillaDocumento::findOrFail($id);

        $validated = $request->validate([
            'titulo' => 'required|string|max:255',
            'prefijo_cite' => 'required|string|max:255',
            'activo' => 'boolean',
            'parametros_default' => 'nullable|array',
            'contenido_estatico' => 'nullable|array',
        ]);

        $plantilla->update($validated);

        return response()->json([
            'message' => 'Plantilla de documento actualizada exitosamente.',
            'plantilla' => $plantilla->fresh()->loadCount('documentos'),
        ]);
    }

    /**
     * Crea una nueva plantilla de documento.
     */
    public function store(Request $request)
    {
        $validated = $request->validate([
            'codigo' => 'required|string|max:100|unique:plantillas_documentos,codigo',
            'titulo' => 'required|string|max:255',
            'prefijo_cite' => 'required|string|max:255',
            'activo' => 'boolean',
            'parametros_default' => 'nullable|array',
            'contenido_estatico' => 'nullable|array',
        ]);

        $plantilla = PlantillaDocumento::create($validated);

        return response()->json([
            'message' => 'Plantilla de documento creada exitosamente.',
            'plantilla' => $plantilla->loadCount('documentos'),
        ], 201);
    }

    /**
     * Sube un archivo de imagen (logo o fondo de agua) de forma limpia al disco del servidor,
     * retornando su URL pública sin inflar la base de datos con Base64.
     */
    public function uploadImagen(Request $request)
    {
        $request->validate([
            'imagen' => 'required|file|image|mimes:jpeg,png,jpg,svg,webp|max:4096',
            'tipo' => 'nullable|string|in:logo,fondo_agua',
        ]);

        $tipo = $request->input('tipo', 'logo');
        $dir = "plantillas/{$tipo}";

        $file = $request->file('imagen');
        $extension = $file->getClientOriginalExtension();
        $nombreLimpio = pathinfo($file->getClientOriginalName(), PATHINFO_FILENAME);
        $slug = \Illuminate\Support\Str::slug($nombreLimpio);
        $fileName = "{$slug}_" . time() . ".{$extension}";

        $path = $file->storeAs($dir, $fileName, 'public');
        $url = \Illuminate\Support\Facades\Storage::url($path);

        return response()->json([
            'message' => 'Imagen subida exitosamente al servidor.',
            'url' => $url,
            'nombre' => $fileName,
            'tipo' => $tipo,
        ], 201);
    }

    /**
     * Retorna la galería de imágenes y logos oficiales disponibles para el sistema.
     */
    public function galeriaImagenes()
    {
        // 1. Logos y fondos institucionales predeterminados del sistema
        $presets = [
            'logos' => [
                [
                    'id' => 'logo-ucpp',
                    'nombre' => 'Logotipo Oficial UCPP',
                    'url' => '/image/plantilla/logo-ucpp.jpg',
                    'tipo' => 'institucional',
                ],
            ],
            'fondos_agua' => [
                [
                    'id' => 'fondo-escudo-bolivia',
                    'nombre' => 'Escudo Oficial del Estado Plurinacional',
                    'url' => '/image/plantilla/fondo-agua.png',
                    'tipo' => 'institucional',
                ],
            ]
        ];

        // 2. Archivos subidos dinámicamente en storage/plantillas/
        $logosSubidos = \Illuminate\Support\Facades\Storage::disk('public')->files('plantillas/logo');
        foreach ($logosSubidos as $archivo) {
            $presets['logos'][] = [
                'id' => basename($archivo),
                'nombre' => basename($archivo),
                'url' => \Illuminate\Support\Facades\Storage::url($archivo),
                'tipo' => 'personalizado',
            ];
        }

        $fondosSubidos = \Illuminate\Support\Facades\Storage::disk('public')->files('plantillas/fondo_agua');
        foreach ($fondosSubidos as $archivo) {
            $presets['fondos_agua'][] = [
                'id' => basename($archivo),
                'nombre' => basename($archivo),
                'url' => \Illuminate\Support\Facades\Storage::url($archivo),
                'tipo' => 'personalizado',
            ];
        }

        return response()->json($presets);
    }

    /**
     * Elimina una plantilla de documento (solo si no tiene documentos emitidos).
     */
    public function destroy(string $id)
    {
        $plantilla = PlantillaDocumento::withCount('documentos')->findOrFail($id);

        if ($plantilla->documentos_count > 0) {
            return response()->json([
                'message' => "No es posible eliminar la plantilla porque ya cuenta con {$plantilla->documentos_count} documento(s) oficial(es) emitido(s). Puede desactivarla en su lugar.",
            ], 422);
        }

        $plantilla->delete();

        return response()->json([
            'message' => 'Plantilla de documento eliminada exitosamente.',
        ]);
    }

    /**
     * Genera un stream PDF de muestra para previsualización o descarga directa en el Studio.
     */
    public function previewPdf(Request $request, string $id)
    {
        $plantilla = PlantillaDocumento::findOrFail($id);
        $codigoTipo = $plantilla->codigo;
        $vista = match ($codigoTipo) {
            'RESPUESTA_SERVICIOS_ADICIONALES' => 'documentos.respuesta_servicios_adicionales',
            'RESPUESTA_ARRENDAMIENTO' => 'documentos.respuesta_arrendamiento',
            default => 'documentos.documento_generico',
        };

        $params = array_merge($plantilla->parametros_default ?? [], $request->input('parametros_default', []));
        $estatico = array_merge($plantilla->contenido_estatico ?? [], $request->input('contenido_estatico', []));

        Carbon::setLocale('es');
        $fechaDoc = Carbon::today();
        $fechaFormateada = $fechaDoc->translatedFormat('d \d\e F \d\e Y');
        $prefijoCite = $plantilla->prefijo_cite ?: 'MEFP/UCPP/ UCFCM/NE N°';

        $naturalezaSimulada = $request->input('naturaleza_juridica', 'Persona natural o jurídica dedicada al comercio');
        $todosRequisitos = $estatico['requisitos_legales_por_naturaleza'] ?? [];
        $requisitosFiltrados = $todosRequisitos[$naturalezaSimulada] ?? null;

        $esComercial = in_array($codigoTipo, ['RESPUESTA_ARRENDAMIENTO', 'RESPUESTA_SERVICIOS_ADICIONALES']);
        $qrTexto = "DOC: {$plantilla->titulo}\nCITE: {$prefijoCite} 001/" . $fechaDoc->format('Y') . ($esComercial ? "\nEVENTO: FERIA INTERNACIONAL DE TECNOLOGÍA 2026" : "");
        $qrBase64 = base64_encode(QrCode::format('svg')->size(120)->generate($qrTexto));

        $tipoEstructura = $estatico['tipo_estructura'] ?? match (true) {
            str_contains($codigoTipo, 'ARRENDAMIENTO') => 'nota_externa',
            str_contains($codigoTipo, 'SERVICIOS') => 'nota_externa',
            str_contains($codigoTipo, 'INFORME') || str_contains($codigoTipo, 'INF') => 'informe_tecnico',
            str_contains($codigoTipo, 'INTERNA') || str_contains($codigoTipo, 'NI') => 'nota_interna',
            str_contains($codigoTipo, 'MEMO') => 'memorandum',
            default => 'en_blanco',
        };

        $esTabular = in_array($tipoEstructura, ['nota_interna', 'informe_tecnico', 'memorandum']);

        $data = [
            'titulo' => $plantilla->titulo,
            'tipo_estructura' => $tipoEstructura,
            'referencia' => $estatico['referencia'] ?? $plantilla->titulo,
            'saludo' => $estatico['saludo'] ?? ($esTabular ? null : 'De mi consideración:'),
            'parrafo_intro' => $estatico['parrafo_intro'] ?? null,
            'parrafos_adicionales' => $estatico['parrafos_adicionales'] ?? [],
            'seccion_antecedentes' => $estatico['seccion_antecedentes'] ?? null,
            'seccion_analisis' => $estatico['seccion_analisis'] ?? null,
            'seccion_conclusiones' => $estatico['seccion_conclusiones'] ?? null,
            'seccion_recomendaciones' => $estatico['seccion_recomendaciones'] ?? null,
            'remitente_nombre' => $estatico['remitente_nombre'] ?? null,
            'remitente_cargo' => $estatico['remitente_cargo'] ?? null,
            'via_nombre' => $estatico['via_nombre'] ?? null,
            'via_cargo' => $estatico['via_cargo'] ?? null,
            'formula_cierre' => $estatico['formula_cierre'] ?? ($esTabular ? 'Es cuanto informo para fines consiguientes.' : 'Atentamente,'),
            'fecha_formateada' => $fechaFormateada,
            'anio' => $fechaDoc->format('Y'),
            'prefijo_cite' => $prefijoCite,
            'cite' => '001',
            'del_texto' => null,
            'destinatario_nombre' => $estatico['destinatario_nombre'] ?? ($esTabular ? 'LIC. DESTINATARIO INTERNO' : ($esComercial ? 'ING. CARLOS MENDOZA FLORES' : 'DESTINATARIO')),
            'destinatario_cargo_institucion' => $estatico['destinatario_cargo'] ?? ($esTabular ? 'DIRECCIÓN / JEFATURA INTERNA' : ($esComercial ? ($params['destinatario_cargo_institucion'] ?? 'REPRESENTANTE LEGAL - GRUPO EMPRESARIAL S.R.L.') : 'CARGO / INSTITUCIÓN')),
            'evento_nombre' => ($esTabular || !$esComercial) ? '' : 'FERIA INTERNACIONAL DE TECNOLOGÍA E INNOVACIÓN 2026',
            'fechas_evento_texto' => ($esTabular || !$esComercial) ? '' : 'del 15 al 18 de octubre del 2026',
            'fecha_montaje_texto' => ($esTabular || !$esComercial) ? '' : '14 de octubre de 2026',
            'fecha_desmontaje_texto' => ($esTabular || !$esComercial) ? '' : '19 de octubre de 2026',
            'espacios_texto' => $codigoTipo === 'RESPUESTA_SERVICIOS_ADICIONALES' ? 'Depósito 4 y Sala de Prensa' : ($esComercial ? 'Auditorio Illimani y Sala VIP' : ''),
            'plazo' => $params['plazo_anticipo'] ?? ($esComercial ? 'tres (3) días hábiles' : null),
            'porcentaje_anticipo' => $params['porcentaje_anticipo'] ?? ($esComercial ? 20 : null),
            'cuenta_anticipo_banco' => $params['cuenta_anticipo_banco'] ?? ($esComercial ? 'Banco Unión S.A.' : null),
            'cuenta_anticipo_numero' => $params['cuenta_anticipo_numero'] ?? ($esComercial ? '10000041434220' : null),
            'cuenta_anticipo_titular' => $params['cuenta_anticipo_titular'] ?? ($esComercial ? 'MEFP-UCPP-RECURSOS PROPIOS' : null),
            'plazo_saldo' => $params['plazo_saldo'] ?? ($esComercial ? 'hasta diez (10) días calendario' : null),
            'porcentaje_saldo' => $params['porcentaje_saldo'] ?? ($esComercial ? 80 : null),
            'porcentaje_garantia' => $params['porcentaje_garantia'] ?? ($esComercial ? ($codigoTipo === 'RESPUESTA_SERVICIOS_ADICIONALES' ? 10 : 20) : null),
            'cuenta_garantia_banco' => $params['cuenta_garantia_banco'] ?? ($esComercial ? 'Banco Unión S.A.' : null),
            'cuenta_garantia_numero' => $params['cuenta_garantia_numero'] ?? ($esComercial ? '10000041433686' : null),
            'cuenta_garantia_titular' => $params['cuenta_garantia_titular'] ?? ($esComercial ? 'MEFP-UCPP-FONDO ROTATIVO' : null),
            'telefono' => $params['telefono'] ?? '',
            'correo_electronico' => $params['correo_electronico'] ?? '',
            'hoja_ruta' => $params['hoja_ruta'] ?? '2026-04812-R',
            'moscas' => $params['moscas'] ?? '',
            'qr_base64' => $qrBase64,
            'naturaleza_juridica_cliente' => $naturalezaSimulada,
            'requisitos_filtrados' => $requisitosFiltrados,
            'todos_requisitos' => $todosRequisitos,
            'contenido_estatico' => $estatico,
            ...$estatico,
        ];

        $pdf = Pdf::loadView($vista, $data)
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

        return $pdf->stream("plantilla_{$codigoTipo}.pdf");
    }

    /**
     * Convierte directamente el HTML final del lienzo Vue (.hoja-carta-fisica) en un PDF
     * usando DomPDF sin ninguna plantilla Blade base: DomPDF solo imprime el HTML exacto de la vista.
     */
    public function htmlAPdf(Request $request)
    {
        $request->validate([
            'html' => 'required_without:paginas_html|nullable|string',
            'paginas_html' => 'required_without:html|nullable|array|min:1',
            'titulo' => 'nullable|string',
        ]);

        $titulo = $request->input('titulo', 'Documento_Oficial');
        $htmlCrudo = $request->input('html');

        if (empty($htmlCrudo)) {
            $paginas = $request->input('paginas_html', []);
            $htmlCrudo = implode("\n", array_map(function ($hojaHtml) {
                if (str_contains($hojaHtml, 'hoja-carta-fisica')) {
                    return $hojaHtml;
                }
                return '<div class="hoja-carta-fisica">' . $hojaHtml . '</div>';
            }, $paginas));
        }

        $pdf = self::construirPdfDesdeHtml($htmlCrudo, $titulo);
        $nombreLimpio = \Illuminate\Support\Str::slug($titulo) . '.pdf';
        return $pdf->download($nombreLimpio);
    }

    public static function construirPdfDesdeHtml(string $htmlCrudo, string $titulo = 'Documento_Oficial')
    {
        // Convertir rutas de imágenes (/image/..., /storage/..., o URLs locales) a base64 embebido
        $htmlProcesado = preg_replace_callback('/src=["\']([^"\']+)["\']/i', function ($matches) {
            $src = $matches[1];
            if (str_starts_with($src, 'data:')) {
                return $matches[0];
            }

            $parsedPath = parse_url($src, PHP_URL_PATH) ?: $src;
            $relPath = ltrim($parsedPath, '/');

            $fullPath = public_path($relPath);
            if (!file_exists($fullPath) && str_starts_with($relPath, 'storage/')) {
                $fullPath = storage_path('app/public/' . substr($relPath, 8));
            }

            if (file_exists($fullPath) && is_file($fullPath)) {
                $mime = mime_content_type($fullPath) ?: 'image/png';
                $base64 = base64_encode(file_get_contents($fullPath));
                return 'src="data:' . $mime . ';base64,' . $base64 . '"';
            }

            return $matches[0];
        }, $htmlCrudo);

        // Fuentes institucionales Century Gothic embebidas en base64
        $fontRegular = base64_encode(file_get_contents(public_path('fonts/CenturyGothic.ttf')));
        $fontBold = base64_encode(file_get_contents(public_path('fonts/CenturyGothic-Bold.ttf')));
        $fontItalic = base64_encode(file_get_contents(public_path('fonts/CenturyGothic-Italic.ttf')));
        $fontBoldItalic = base64_encode(file_get_contents(public_path('fonts/CenturyGothic-BoldItalic.ttf')));

        $tituloEscapado = e($titulo);

        $documentoHtml = <<<HTML
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <title>{$tituloEscapado}</title>
    <style>
        @font-face {
            font-family: "Century Gothic";
            src: url("data:font/truetype;base64,{$fontRegular}");
            font-weight: normal;
            font-style: normal;
        }
        @font-face {
            font-family: "Century Gothic";
            src: url("data:font/truetype;base64,{$fontBold}");
            font-weight: bold;
            font-style: normal;
        }
        @font-face {
            font-family: "Century Gothic";
            src: url("data:font/truetype;base64,{$fontItalic}");
            font-weight: normal;
            font-style: italic;
        }
        @font-face {
            font-family: "Century Gothic";
            src: url("data:font/truetype;base64,{$fontBoldItalic}");
            font-weight: bold;
            font-style: italic;
        }

        @page {
            size: letter portrait;
            margin: 0;
        }

        html, body {
            margin: 0;
            padding: 0;
            background: #ffffff;
            font-family: "Century Gothic", Arial, sans-serif;
            font-size: 11pt;
            line-height: 1.15;
            color: #1a1a1a;
        }

        /* Hoja física Carta exactamente igual al lienzo Vue (sin plantilla base DomPDF) */
        .hoja-carta-fisica {
            position: relative;
            width: 16.49cm; /* 21.59cm - 2.55cm izq - 2.55cm der */
            height: 20.79cm; /* 27.90cm - 3.76cm top - 3.35cm bottom (0.4mm margen anti-hoja-extra) */
            padding-top: 3.76cm;
            padding-bottom: 3.35cm;
            padding-left: 2.55cm;
            padding-right: 2.55cm;
            margin: 0;
            background: #ffffff;
            overflow: hidden;
            page-break-after: always;
            break-after: page;
            page-break-inside: avoid;
            break-inside: avoid;
        }
        .hoja-carta-fisica:last-child {
            page-break-after: avoid;
            break-after: avoid;
        }

        /* Marca de agua centrada en la hoja Carta */
        .watermark-carta {
            position: absolute;
            top: 6.7cm;
            left: 3.54cm;
            width: 14.5cm;
            height: 14.5cm;
            z-index: 0;
        }
        .watermark-carta img {
            width: 14.5cm;
            height: auto;
        }

        /* Encabezado institucional enviado desde la vista Vue */
        .header-logo-carta {
            position: absolute;
            top: 0.91cm;
            left: 2.55cm;
            height: 2.4cm;
            z-index: 10;
        }
        .header-logo-carta img {
            height: 2.4cm;
            width: auto;
        }

        /* Cuerpo de contenido de cada hoja */
        .cuerpo-contenido-hoja {
            position: relative;
            z-index: 10;
            width: 100%;
            max-height: 20.75cm;
            overflow: hidden;
            text-align: justify;
            color: #1a1a1a;
        }

        /* Pie de página institucional enviado desde la vista Vue (Logo MEFP + Página X de Y + Info Oficina) */
        .footer-carta {
            position: absolute;
            bottom: 0.55cm;
            left: 1.8cm;
            right: 1.8cm;
            height: 2.4cm;
            z-index: 10;
        }
        .footer-carta > img {
            position: absolute;
            left: 0;
            bottom: 0;
            height: 2.1cm;
            width: auto;
        }
        .footer-carta > div {
            position: absolute;
            right: 0;
            bottom: 0;
            text-align: right;
        }
        .footer-carta > div > div {
            text-align: right;
            font-size: 8.5pt;
            color: #000000;
            margin-bottom: 3pt;
            padding-right: 2pt;
        }
        .footer-carta > div img {
            height: 1.75cm;
            width: auto;
            display: inline-block;
        }

        /* Utilitarios tipográficos y de espaciado del lienzo Vue */
        p { margin-top: 0; margin-bottom: 2pt; }
        .m-0 { margin: 0 !important; }
        .text-justify { text-align: justify; }
        .text-left { text-align: left; }
        .text-right { text-align: right; }
        .text-center { text-align: center; }
        .font-bold, b, strong { font-weight: bold; }
        .font-semibold { font-weight: bold; }
        .font-normal { font-weight: normal; }
        .uppercase { text-transform: uppercase; }
        .underline { text-decoration: underline; }
        .whitespace-pre-line { white-space: pre-line; }
        .break-words { word-wrap: break-word; overflow-wrap: break-word; }

        .text-\[8pt\] { font-size: 8pt; }
        .text-\[8\.5pt\] { font-size: 8.5pt; }
        .text-\[9pt\] { font-size: 9pt; }
        .text-\[9\.5pt\] { font-size: 9.5pt; }
        .text-\[10pt\] { font-size: 10pt; }
        .text-\[11pt\] { font-size: 11pt; }
        .text-\[12pt\] { font-size: 12pt; }
        .text-\[13pt\] { font-size: 13pt; }

        .leading-\[1\.2\] { line-height: 1.06; }
        .leading-\[1\.18\] { line-height: 1.04; }
        .leading-\[1\.15\] { line-height: 1.02; }
        .leading-tight { line-height: 1.05; }

        .mb-8 { margin-bottom: 14pt; }
        .mb-3\.5 { margin-bottom: 6pt; }
        .mb-3 { margin-bottom: 5pt; }
        .mb-2\.5 { margin-bottom: 4pt; }
        .mb-2 { margin-bottom: 4pt; }
        .mb-1 { margin-bottom: 2pt; }
        .mb-0\.5 { margin-bottom: 1pt; }
        .mt-1 { margin-top: 2pt; }
        .mt-2 { margin-top: 4pt; }
        .mt-4 { margin-top: 8pt; }
        .mt-8 { margin-top: 14pt; }
        .my-3 { margin-top: 6pt; margin-bottom: 6pt; }
        .pt-2 { padding-top: 4pt; }
        .pt-4 { padding-top: 8pt; }
        .pb-1 { padding-bottom: 2pt; }
        .py-0\.5 { padding-top: 1pt; padding-bottom: 1pt; }
        .pl-4 { padding-left: 12pt; }
        .pl-7 { padding-left: 20pt; }
        .pl-11 { padding-left: 30pt; }
        .ml-4 { margin-left: 12pt; }
        .mx-auto { margin-left: auto; margin-right: auto; }
        .max-w-\[260px\] { max-width: 260px; }

        .border-b-2 { border-bottom: 1.5pt solid #000000; }
        .border-t { border-top: 0.75pt solid #000000; }
        .border-black { border-color: #000000; }

        .text-\[\#990033\] { color: #990033; }
        .text-\[\#c00000\] { color: #c00000; }
        .text-blue-800 { color: #1e40af; }
        .text-black { color: #000000; }

        /* Bloque firma y QR (flex -> table para DomPDF) */
        .cuerpo-contenido-hoja .flex.items-end.justify-between {
            display: table;
            width: 100%;
            margin-top: 8pt;
        }
        .cuerpo-contenido-hoja .flex.items-end.justify-between > div:first-child {
            display: table-cell;
            vertical-align: bottom;
            text-align: left;
        }
        .cuerpo-contenido-hoja .flex.items-end.justify-between > div:last-child {
            display: table-cell;
            vertical-align: bottom;
            text-align: right;
        }
        .cuerpo-contenido-hoja .flex.items-end.justify-between img {
            display: inline-block;
            width: 2.2cm;
            height: 2.2cm;
        }

        /* Requisitos legales con viñeta romana */
        .flex.items-start {
            display: block;
            margin-bottom: 1pt;
        }
        .flex.items-start > span.shrink-0 {
            display: inline-block;
            width: 16pt;
        }

        /* Tablas Oficiales (Formulario de Verificación de Habilitación / Inhabilitación) */
        .tabla-nota-interna-oficial {
            width: 100%;
            border-collapse: collapse;
            table-layout: fixed;
            margin-top: 4pt;
            margin-bottom: 6pt;
            font-size: 8.5pt;
            line-height: 1.12;
            page-break-inside: avoid;
        }
        .tabla-nota-interna-oficial tr {
            page-break-inside: avoid;
        }
        .tabla-nota-interna-oficial th,
        .tabla-nota-interna-oficial td {
            border: 0.75pt solid #000000;
            padding: 2.5pt 4pt;
            vertical-align: middle;
            word-wrap: break-word;
            overflow-wrap: break-word;
        }
        .tabla-nota-interna-oficial th {
            background-color: #d9d9d9;
            font-weight: bold;
            color: #000000;
            text-align: center;
        }
        .tabla-verificacion-oficial {
            width: 100%;
            border-collapse: collapse;
            table-layout: fixed;
            margin-bottom: 10pt;
            font-size: 10pt;
            line-height: 1.18;
        }
        .tabla-verificacion-oficial th,
        .tabla-verificacion-oficial td {
            border: 0.75pt solid #000000;
            padding: 4.5pt 6pt;
            vertical-align: middle;
            word-wrap: break-word;
            overflow-wrap: break-word;
        }
        .tabla-verificacion-oficial .th-celeste {
            background-color: #d9e2f3;
            font-weight: bold;
            color: #000000;
        }
        .tabla-criterios-continua {
            margin-top: -0.75pt;
            border-top: none;
        }
        .tabla-criterios-continua td {
            border-top: none;
        }
        .linea-dato-verif {
            display: block;
            border-bottom: 0.6pt solid #222222;
            min-height: 13pt;
            padding-bottom: 1pt;
        }
        .casilla-check-box {
            display: inline-block;
            width: 9pt;
            height: 9pt;
            border: 0.85pt solid #000000;
            text-align: center;
            line-height: 8.5pt;
            font-size: 8pt;
            font-weight: bold;
            margin-right: 4pt;
            vertical-align: middle;
        }
        .opcion-resultado-fila {
            margin-bottom: 6pt;
            font-size: 10pt;
            line-height: 1.25;
        }
        .opcion-resultado-fila:last-child {
            margin-bottom: 0;
        }
        .linea-guia-justif {
            border-bottom: 0.6pt solid #333333;
            height: 18pt;
            margin-bottom: 4pt;
        }
        .verif-titulo-principal {
            text-align: center;
            font-weight: bold;
            font-size: 10.5pt;
            line-height: 1.2;
            margin-bottom: 6pt;
        }
        .verif-finalidad {
            text-align: justify;
            font-size: 10pt;
            line-height: 1.2;
            margin-bottom: 10pt;
        }
        .verif-nota-legal {
            text-align: justify;
            font-size: 10pt;
            line-height: 1.2;
            margin-top: 8pt;
        }
        .verif-si-no-opcion {
            display: inline-block;
            margin: 0 5pt;
            white-space: nowrap;
        }

        table {
            width: 100%;
            border-collapse: collapse;
        }
        td {
            vertical-align: top;
        }
    </style>
</head>
<body>
{$htmlProcesado}
</body>
</html>
HTML;

        $pdf = Pdf::loadHTML($documentoHtml)
            ->setPaper('letter', 'portrait')
            ->setOptions([
                'font_dir' => storage_path('fonts'),
                'font_cache' => storage_path('fonts'),
                'isHtml5ParserEnabled' => true,
                'isRemoteEnabled' => true,
                'isPhpEnabled' => false,
                'defaultFont' => 'sans-serif',
                'chroot' => [base_path(), public_path(), storage_path()],
            ]);

        return $pdf;
    }
}
