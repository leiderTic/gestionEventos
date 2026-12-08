<?php

namespace App\Services;

use App\Http\Controllers\PlantillaDocumentoController;
use PhpOffice\PhpWord\PhpWord;
use PhpOffice\PhpWord\Shared\Converter;
use PhpOffice\PhpWord\Shared\Html;

/**
 * Convierte en .docx el HTML del canvas de una plantilla con formato_salida = docx (equivalente Word de
 * PlantillaDocumentoController::construirPdfDesdeHtml: PhpWord solo convierte, el diseño es del canvas).
 *
 * El cuerpo es el contenido sin paginar (Word pagina solo). Encabezado (logo), pie (imágenes y "Página X de Y")
 * y márgenes son los de la hoja de la plantilla y se arman como partes reales de Word.
 */
class DocumentoWord
{
    // Medidas del canvas (DocumentoHojaCanvas.vue): logo del encabezado e imágenes del pie, en cm
    private const ALTO_LOGO_CM = 2.4;
    private const ALTO_PIE_IZQUIERDO_CM = 2.1;
    private const ALTO_PIE_DERECHO_CM = 1.75;
    private const DISTANCIA_PIE_CM = 0.8;

    /**
     * @param array $hoja margenes (cm: superior, inferior, izquierdo, derecho, encabezado), logo_url,
     *                    pie_logo_izquierdo_url, pie_logo_derecho_url, mostrar_pie_pagina
     * @return string ruta del .docx temporal (quien lo envía lo borra)
     */
    public static function construir(string $html, array $hoja): string
    {
        $margenes = $hoja['margenes'] ?? [];
        $word = new PhpWord();
        $word->setDefaultFontName('Century Gothic');
        $word->setDefaultFontSize(11);

        $seccion = $word->addSection([
            'pageSizeW' => Converter::inchToTwip(8.5),
            'pageSizeH' => Converter::inchToTwip(11),
            'marginTop' => Converter::cmToTwip((float) ($margenes['superior'] ?? 3.76)),
            'marginBottom' => Converter::cmToTwip((float) ($margenes['inferior'] ?? 3.35)),
            'marginLeft' => Converter::cmToTwip((float) ($margenes['izquierdo'] ?? 2.55)),
            'marginRight' => Converter::cmToTwip((float) ($margenes['derecho'] ?? 2.55)),
            'headerHeight' => Converter::cmToTwip((float) ($margenes['encabezado'] ?? 0.91)),
            'footerHeight' => Converter::cmToTwip(self::DISTANCIA_PIE_CM),
        ]);

        $logo = self::imagen($hoja['logo_url'] ?? null);
        if ($logo) {
            $seccion->addHeader()->addImage($logo, ['height' => Converter::cmToPoint(self::ALTO_LOGO_CM), 'unit' => 'pt']);
        }

        if (($hoja['mostrar_pie_pagina'] ?? true) !== false) {
            $pie = $seccion->addFooter();
            $tabla = $pie->addTable();
            $fila = $tabla->addRow();
            $izquierda = $fila->addCell(Converter::cmToTwip(8));
            $derecha = $fila->addCell(Converter::cmToTwip(8.5));
            $imagenIzquierda = self::imagen($hoja['pie_logo_izquierdo_url'] ?? null);
            if ($imagenIzquierda) {
                $izquierda->addImage($imagenIzquierda, ['height' => Converter::cmToPoint(self::ALTO_PIE_IZQUIERDO_CM), 'unit' => 'pt']);
            }
            $derecha->addPreserveText('Página {PAGE} de {NUMPAGES}', ['size' => 8.5], ['alignment' => 'right', 'spaceAfter' => 60]);
            $imagenDerecha = self::imagen($hoja['pie_logo_derecho_url'] ?? null);
            if ($imagenDerecha) {
                $derecha->addImage($imagenDerecha, ['height' => Converter::cmToPoint(self::ALTO_PIE_DERECHO_CM), 'unit' => 'pt', 'alignment' => 'right']);
            }
        }

        // Se conservan los espacios entre etiquetas ("<b>ENTREGA:</b> 26/12...")
        Html::addHtml($seccion, self::normalizarHtml($html), false, true);

        $ruta = tempnam(sys_get_temp_dir(), 'docx_');
        $word->save($ruta, 'Word2007');

        return $ruta;
    }

    /**
     * El navegador reescribe los estilos al serializar el DOM: colores en rgb(), bordes como "ancho estilo color"
     * y la familia entre comillas. PhpWord solo lee bordes "ancho #RRGGBB estilo" y toma la familia tal cual.
     * Las imágenes del cuerpo se reemplazan por su ruta real si están permitidas; las demás se quitan.
     */
    public static function normalizarHtml(string $html): string
    {
        $html = preg_replace_callback('/style="([^"]*)"/i', function ($m) {
            $css = html_entity_decode($m[1], ENT_QUOTES | ENT_HTML5);
            $css = preg_replace_callback(
                '/rgba?\(\s*(\d+)\s*,\s*(\d+)\s*,\s*(\d+)\s*(?:,\s*[\d.]+\s*)?\)/i',
                fn ($c) => sprintf('#%02X%02X%02X', $c[1], $c[2], $c[3]),
                $css
            );
            $css = preg_replace_callback('/(border(?:-(?:top|right|bottom|left))?)\s*:\s*([^;]+)/i', function ($b) {
                $partes = preg_split('/\s+/', trim($b[2]));
                $ancho = collect($partes)->first(fn ($p) => preg_match('/^\d/', $p));
                $color = collect($partes)->first(fn ($p) => str_starts_with($p, '#'));
                $estilo = collect($partes)->first(fn ($p) => preg_match('/^(solid|dashed|dotted|double|none)$/i', $p));
                if ($estilo === 'none' || !$ancho) {
                    return $b[1] . ': none';
                }

                return $b[1] . ': ' . $ancho . ' ' . ($color ?: '#000000') . ' ' . ($estilo ?: 'solid');
            }, $css);
            $css = preg_replace_callback('/font-family\s*:\s*([^;]+)/i', fn ($f) => 'font-family: ' . trim(explode(',', str_replace(['"', "'"], '', $f[1]))[0]), $css);

            return 'style="' . htmlspecialchars($css, ENT_QUOTES | ENT_HTML5) . '"';
        }, $html);

        $html = preg_replace_callback('/<img\b[^>]*>/i', function ($m) {
            if (!preg_match('/src=["\']([^"\']+)["\']/i', $m[0], $src)) {
                return '';
            }
            $ruta = PlantillaDocumentoController::rutaImagenPermitida($src[1]);

            return $ruta ? str_replace($src[0], 'src="' . $ruta . '"', $m[0]) : '';
        }, $html);

        return self::comoXhtml($html);
    }

    /** PhpWord carga el HTML como XML: el del navegador (<br>, <hr>, &nbsp;, comentarios de Vue) se reescribe bien formado. */
    private static function comoXhtml(string $html): string
    {
        $dom = new \DOMDocument();
        $errores = libxml_use_internal_errors(true);
        $dom->loadHTML('<html><head><meta http-equiv="Content-Type" content="text/html; charset=utf-8"></head><body>' . $html . '</body></html>');
        libxml_clear_errors();
        libxml_use_internal_errors($errores);

        $xhtml = '';
        foreach ($dom->getElementsByTagName('body')->item(0)?->childNodes ?? [] as $nodo) {
            if ($nodo->nodeType !== XML_COMMENT_NODE) {
                $xhtml .= $dom->saveXML($nodo);
            }
        }

        return $xhtml;
    }

    private static function imagen(?string $url): ?string
    {
        return $url ? PlantillaDocumentoController::rutaImagenPermitida($url) : null;
    }
}
