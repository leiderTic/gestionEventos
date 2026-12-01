<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <title>@yield('titulo', 'Documento Institucional - UCPP')</title>
    @php
        $logoUcpp = base64_encode(file_get_contents(public_path('image/plantilla/logo-ucpp-oficial.png')));
        $logoMefp = base64_encode(file_get_contents(public_path('image/plantilla/logo-mefp.png')));
        $infoOficina = base64_encode(file_get_contents(public_path('image/plantilla/info-oficina.png')));
        $fontRegular = base64_encode(file_get_contents(public_path('fonts/CenturyGothic.ttf')));
        $fontBold = base64_encode(file_get_contents(public_path('fonts/CenturyGothic-Bold.ttf')));
        $fontItalic = base64_encode(file_get_contents(public_path('fonts/CenturyGothic-Italic.ttf')));
        $fontBoldItalic = base64_encode(file_get_contents(public_path('fonts/CenturyGothic-BoldItalic.ttf')));

        // Configuración dinámica del logo superior (Encabezado)
        $rawLogoUrl = $logo_url ?? '/image/plantilla/logo-ucpp-oficial.png';
        $logoSrc = '';
        if (str_starts_with($rawLogoUrl, 'data:image')) {
            $logoSrc = $rawLogoUrl;
        } else {
            $rutaLogo = public_path(ltrim($rawLogoUrl, '/'));
            if (!file_exists($rutaLogo) && str_starts_with($rawLogoUrl, '/storage/')) {
                $rutaLogo = storage_path('app/public/' . substr($rawLogoUrl, 9));
            }
            if (file_exists($rutaLogo)) {
                $mimeLogo = mime_content_type($rutaLogo) ?: 'image/png';
                $logoSrc = 'data:' . $mimeLogo . ';base64,' . base64_encode(file_get_contents($rutaLogo));
            } else {
                $logoSrc = 'data:image/png;base64,' . $logoUcpp;
            }
        }

        // Configuración dinámica de marca de agua / fondo de agua
        $mostrarFondoAgua = ($mostrar_fondo_agua ?? true);
        if ($mostrarFondoAgua === false || $mostrarFondoAgua === '0' || $mostrarFondoAgua === 0 || $mostrarFondoAgua === 'false') {
            $mostrarFondoAgua = false;
        } else {
            $mostrarFondoAgua = true;
        }

        $fondoAguaSrc = '';
        if ($mostrarFondoAgua) {
            $rawFondoAgua = $fondo_agua_url ?? '/image/plantilla/fondo-agua.png';
            if (str_starts_with($rawFondoAgua, 'data:image')) {
                $fondoAguaSrc = $rawFondoAgua;
            } else {
                $rutaLocal = public_path(ltrim($rawFondoAgua, '/'));
                if (!file_exists($rutaLocal) && str_starts_with($rawFondoAgua, '/storage/')) {
                    $rutaLocal = storage_path('app/public/' . substr($rawFondoAgua, 9));
                }
                if (file_exists($rutaLocal)) {
                    $mime = mime_content_type($rutaLocal) ?: 'image/png';
                    $fondoAguaSrc = 'data:' . $mime . ';base64,' . base64_encode(file_get_contents($rutaLocal));
                } else {
                    $rutaDefault = public_path('image/plantilla/fondo-agua.png');
                    if (file_exists($rutaDefault)) {
                        $fondoAguaSrc = 'data:image/png;base64,' . base64_encode(file_get_contents($rutaDefault));
                    }
                }
            }
        }

        $rawOpacidad = $fondo_agua_opacidad ?? 25;
        $opacidadFondoAgua = (float)$rawOpacidad;
        if ($opacidadFondoAgua > 1) {
            $opacidadFondoAgua = $opacidadFondoAgua / 100;
        }
        if ($opacidadFondoAgua <= 0) {
            $opacidadFondoAgua = 0.25;
        }
    @endphp
    <style>
        @font-face {
            font-family: "Century Gothic";
            src: url("data:font/truetype;base64,{{ $fontRegular }}");
            font-weight: normal;
            font-style: normal;
        }
        @font-face {
            font-family: "Century Gothic";
            src: url("data:font/truetype;base64,{{ $fontBold }}");
            font-weight: bold;
            font-style: normal;
        }
        @font-face {
            font-family: "Century Gothic";
            src: url("data:font/truetype;base64,{{ $fontItalic }}");
            font-weight: normal;
            font-style: italic;
        }
        @font-face {
            font-family: "Century Gothic";
            src: url("data:font/truetype;base64,{{ $fontBoldItalic }}");
            font-weight: bold;
            font-style: italic;
        }

        @page {
            size: letter portrait;
            margin-top: 3.76cm;
            margin-bottom: 4.01cm;
            margin-left: 2.55cm;
            margin-right: 2.55cm;
        }

        body {
            font-family: "Century Gothic", Arial, sans-serif;
            font-size: 11pt;
            color: #1a1a1a;
            line-height: 1.15;
            margin: 0;
            padding: 0;
        }

        /* MARCA DE AGUA CENTRADA */
        .watermark {
            position: fixed;
            top: 50%;
            left: 50%;
            width: 14.5cm;
            height: 14.5cm;
            margin-top: -7.25cm;
            margin-left: -7.25cm;
            z-index: -1000;
            text-align: center;
            opacity: {{ $opacidadFondoAgua }};
        }
        .watermark img {
            width: 100%;
            height: auto;
            opacity: {{ $opacidadFondoAgua }};
        }

        /* ENCABEZADO FIJO */
        header {
            position: fixed;
            top: -2.85cm;
            left: 0cm;
            height: 2.4cm;
        }
        .header-logo {
            height: 2.4cm;
            width: auto;
        }

        /* PIE DE PÁGINA FIJO OFICIAL (CALIBRADO 1:1 CON EL LIENZO) */
        footer {
            position: fixed;
            bottom: -3.36cm;
            left: -0.75cm;
            right: -0.75cm;
            height: 2.4cm;
        }
        .footer-table {
            width: 100%;
            border-collapse: collapse;
        }
        .footer-table td {
            vertical-align: bottom;
            padding: 0;
        }
        .footer-logo-mefp {
            height: 2.1cm;
            width: auto;
        }
        .footer-info-oficina {
            height: 1.75cm;
            width: auto;
            margin-top: 0.42cm;
        }

        /* CONTENIDO DINÁMICO */
        .content-body {
            width: 100%;
        }

        /* UTILITARIOS COMUNES */
        p {
            margin-top: 0;
            margin-bottom: 5px;
        }
        .text-justify { text-align: justify; }
        .text-center { text-align: center; }
        .text-right { text-align: right; }
        .text-left { text-align: left; }
        .bold { font-weight: bold; }
        .italic { font-style: italic; }
        .underline { text-decoration: underline; }
        .uppercase { text-transform: uppercase; }
        .whitespace-pre-line { white-space: pre-line; }
        .break-words { word-wrap: break-word; overflow-wrap: break-word; }
    </style>
    @yield('estilos_adicionales')
</head>
<body>

    @if($mostrarFondoAgua && !empty($fondoAguaSrc))
    @hasSection('sin_marca_agua')
    @else
    <div class="watermark">
        <img src="{{ $fondoAguaSrc }}" alt="Marca de agua institucional" />
    </div>
    @endif
    @endif

    @hasSection('sin_encabezado')
    @else
    <header>
        <img src="{{ $logoSrc }}" class="header-logo" alt="Logo Institucional" />
    </header>
    @endif

    @hasSection('sin_pie')
    @else
    <footer>
        <table class="footer-table">
            <tr>
                <td style="width: 48%; text-align: left; vertical-align: bottom;">
                    <img src="data:image/png;base64,{{ $logoMefp }}" class="footer-logo-mefp" alt="Logo Ministerio" />
                </td>
                <td style="width: 52%; text-align: right; vertical-align: bottom;">
                    <img src="data:image/png;base64,{{ $infoOficina }}" class="footer-info-oficina" alt="Oficina Central" />
                </td>
            </tr>
        </table>
    </footer>
    @endif

    <div class="content-body">
        @yield('contenido')
    </div>

    @hasSection('sin_pie')
    @else
    <script type="text/php">
        if (isset($pdf)) {
            $pdf->page_script(function ($pageNumber, $pageCount, $canvas, $fontMetrics) {
                $fontReg = $fontMetrics->getFont("Century Gothic", "normal") ?: $fontMetrics->getFont("helvetica", "normal");
                $fontBold = $fontMetrics->getFont("Century Gothic", "bold") ?: $fontMetrics->getFont("helvetica", "bold");
                $size = 8.5;
                $color = array(0.08, 0.08, 0.08);

                $p1 = "Página ";
                $p2 = (string) $pageNumber;
                $p3 = " de ";
                $p4 = (string) $pageCount;

                $w1 = $fontMetrics->get_text_width($p1, $fontReg, $size);
                $w2 = $fontMetrics->get_text_width($p2, $fontBold, $size);
                $w3 = $fontMetrics->get_text_width($p3, $fontReg, $size);
                $w4 = $fontMetrics->get_text_width($p4, $fontBold, $size);
                $totalW = $w1 + $w2 + $w3 + $w4;

                // Alineado a la derecha exactamente encima de OFICINA CENTRAL (margen derecho 1.8cm = 51pt desde 612pt)
                $xRight = 556;
                $x = $xRight - $totalW;
                $y = 702;

                $canvas->text($x, $y, $p1, $fontReg, $size, $color);
                $canvas->text($x + $w1, $y, $p2, $fontBold, $size, $color);
                $canvas->text($x + $w1 + $w2, $y, $p3, $fontReg, $size, $color);
                $canvas->text($x + $w1 + $w2 + $w3, $y, $p4, $fontBold, $size, $color);
            });
        }
    </script>
    @endif
</body>
</html>
