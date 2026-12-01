<?php

namespace Tests\Feature;

use App\Models\Cotizacion;
use App\Models\PlantillaDocumento;
use App\Models\User;
use Barryvdh\DomPDF\Facade\Pdf;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class DocumentoRespuestaPdfTest extends TestCase
{
    /**
     * Prepara el dataset estándar para la vista Blade del documento.
     */
    private function prepararDatosDocumentoPrueba(PlantillaDocumento $plantilla, array $overrides = []): array
    {
        $codigoTipo = $plantilla->codigo;
        $params = $plantilla->parametros_default ?? [];
        $estatico = $plantilla->contenido_estatico ?? [];

        $datosBase = [
            'fecha_formateada' => '15 de octubre de 2026',
            'anio' => '2026',
            'prefijo_cite' => $plantilla->prefijo_cite ?: 'MEFP/UCPP/ UCFCM/NE N°',
            'cite' => '045',
            'del_texto' => '10 de octubre de 2026',
            'destinatario_nombre' => 'LIC. ROBERTO GÓMEZ ÁLVAREZ',
            'destinatario_cargo_institucion' => 'GERENTE GENERAL - CORPORACIÓN ANDINA S.R.L.',
            'evento_nombre' => 'EXPO CUMBRE EMPRESARIAL INTERNACIONAL 2026',
            'fechas_evento_texto' => 'del 15 al 18 de octubre del 2026',
            'fecha_montaje_texto' => '14 de octubre de 2026',
            'fecha_desmontaje_texto' => '19 de octubre de 2026',
            'espacios_texto' => $codigoTipo === 'RESPUESTA_SERVICIOS_ADICIONALES' ? 'Depósito 4 y Sala de Prensa' : 'Auditorio Illimani y Sala VIP',
            'plazo' => $params['plazo_anticipo'] ?? 'tres (3) días hábiles',
            'porcentaje_anticipo' => $params['porcentaje_anticipo'] ?? 20,
            'cuenta_anticipo_banco' => $params['cuenta_anticipo_banco'] ?? 'Banco Unión S.A.',
            'cuenta_anticipo_numero' => $params['cuenta_anticipo_numero'] ?? '10000041434220',
            'cuenta_anticipo_titular' => $params['cuenta_anticipo_titular'] ?? 'MEFP-UCPP-RECURSOS PROPIOS',
            'plazo_saldo' => $params['plazo_saldo'] ?? 'hasta diez (10) días calendario',
            'porcentaje_saldo' => $params['porcentaje_saldo'] ?? 80,
            'porcentaje_garantia' => $params['porcentaje_garantia'] ?? ($codigoTipo === 'RESPUESTA_SERVICIOS_ADICIONALES' ? 10 : 20),
            'cuenta_garantia_banco' => $params['cuenta_garantia_banco'] ?? 'Banco Unión S.A.',
            'cuenta_garantia_numero' => $params['cuenta_garantia_numero'] ?? '10000041433686',
            'cuenta_garantia_titular' => $params['cuenta_garantia_titular'] ?? 'MEFP-UCPP-FONDO ROTATIVO',
            'telefono' => $params['telefono'] ?? '77240445',
            'correo_electronico' => $params['correo_electronico'] ?? 'heidy.burgoa@economiayfinanzas.gob.bo',
            'hoja_ruta' => '2026-04812-R',
            'moscas' => $params['moscas'] ?? 'RMRR/JLJC/HABB',
            'qr_base64' => '',
            'naturaleza_juridica_cliente' => 'Persona natural o jurídica dedicada al comercio',
            'requisitos_filtrados' => ($estatico['requisitos_legales_por_naturaleza'] ?? [])['Persona natural o jurídica dedicada al comercio'] ?? null,
            'todos_requisitos' => $estatico['requisitos_legales_por_naturaleza'] ?? [],
            'contenido_estatico' => $estatico,
            'fondo_agua_url' => $params['fondo_agua_url'] ?? null,
            'fondo_agua_opacidad' => $params['fondo_agua_opacidad'] ?? 25,
            'mostrar_fondo_agua' => $params['mostrar_fondo_agua'] ?? true,
            'logo_url' => $params['logo_url'] ?? null,
        ];

        return array_merge($datosBase, $estatico, $overrides);
    }

    /**
     * Configura y renderiza Dompdf para la vista indicada.
     */
    private function renderizarDompdf(string $vista, array $datos)
    {
        $pdf = Pdf::loadView($vista, $datos)
            ->setPaper('letter', 'portrait')
            ->setOptions([
                'isHtml5ParserEnabled' => true,
                'isRemoteEnabled' => true,
                'isPhpEnabled' => true,
                'defaultFont' => 'sans-serif',
            ]);

        $dompdf = $pdf->getDomPDF();
        $dompdf->render();

        return $dompdf;
    }

    /**
     * TEST 1: Verifica que la plantilla de Respuesta de Arrendamiento
     * genere EXACTAMENTE 2 páginas oficiales sin desbordamientos.
     */
    public function test_plantilla_respuesta_arrendamiento_genera_exactamente_dos_paginas(): void
    {
        $plantilla = PlantillaDocumento::where('codigo', 'RESPUESTA_ARRENDAMIENTO')->firstOrFail();
        $datos = $this->prepararDatosDocumentoPrueba($plantilla);

        $dompdf = $this->renderizarDompdf('documentos.respuesta_arrendamiento', $datos);
        $totalPaginas = $dompdf->getCanvas()->get_page_count();

        $this->assertEquals(
            2,
            $totalPaginas,
            "La plantilla de RESPUESTA_ARRENDAMIENTO debe tener exactamente 2 páginas, pero generó {$totalPaginas} páginas."
        );
    }

    /**
     * TEST 2: Verifica que la plantilla de Servicios Adicionales
     * genere EXACTAMENTE 2 páginas oficiales.
     */
    public function test_plantilla_respuesta_servicios_adicionales_genera_exactamente_dos_paginas(): void
    {
        $plantilla = PlantillaDocumento::where('codigo', 'RESPUESTA_SERVICIOS_ADICIONALES')->firstOrFail();
        $datos = $this->prepararDatosDocumentoPrueba($plantilla);

        $dompdf = $this->renderizarDompdf('documentos.respuesta_servicios_adicionales', $datos);
        $totalPaginas = $dompdf->getCanvas()->get_page_count();

        $this->assertEquals(
            2,
            $totalPaginas,
            "La plantilla de RESPUESTA_SERVICIOS_ADICIONALES debe tener exactamente 2 páginas, pero generó {$totalPaginas} páginas."
        );
    }

    /**
     * TEST 3: Verifica que el documento contenga el CITE, destinatario,
     * y el pie institucional de firma sin que quede cortado.
     */
    public function test_documento_contiene_bloques_esenciales_de_firma_y_cite(): void
    {
        $plantilla = PlantillaDocumento::where('codigo', 'RESPUESTA_ARRENDAMIENTO')->firstOrFail();
        $datos = $this->prepararDatosDocumentoPrueba($plantilla, [
            'cite' => 'TEST-099',
            'destinatario_nombre' => 'DR. ALBERTO ROJAS QUISPE',
        ]);

        $htmlRenderizado = view('documentos.respuesta_arrendamiento', $datos)->render();

        // Verificaciones críticas de estructura
        $this->assertStringContainsString('TEST-099', $htmlRenderizado, 'El CITE debe estar presente en el HTML.');
        $this->assertStringContainsString('DR. ALBERTO ROJAS QUISPE', $htmlRenderizado, 'El destinatario debe figurar en el documento.');
        $this->assertStringContainsString('Atentamente,', $htmlRenderizado, 'El bloque de despedida/firma debe figurar en el documento.');
        $this->assertStringContainsString('Adj: Cotización', $htmlRenderizado, 'El pie institucional de archivo y anexos debe figurar en el documento.');
        $this->assertStringContainsString('page_script', $htmlRenderizado, 'El script de numeración institucional de páginas debe estar presente.');
        $this->assertStringContainsString('Página ' , $htmlRenderizado, 'La etiqueta de paginación oficial debe figurar en el pie.');
    }

    /**
     * TEST 4: Prueba de resistencia (Stress Test).
     * Si se agregan párrafos o cláusulas excesivas, el sistema detecta
     * que la estructura se rompe y sobrepasa las 2 páginas.
     */
    public function test_sistema_detecta_desbordamiento_a_tres_paginas_ante_parrafos_excesivos(): void
    {
        $plantilla = PlantillaDocumento::where('codigo', 'RESPUESTA_ARRENDAMIENTO')->firstOrFail();
        
        // Inyectamos 30 cláusulas largas artificiales para forzar el desbordamiento
        $datosConDesbordamiento = $this->prepararDatosDocumentoPrueba($plantilla, [
            'requisitos_filtrados' => [
                'titulo' => 'Requisitos de prueba extrema',
                'requisitos' => array_fill(0, 30, 'Cláusula legal exageradamente larga para verificar que la prueba automatizada detecta desbordamientos fuera de la Hoja 2.')
            ]
        ]);

        $dompdf = $this->renderizarDompdf('documentos.respuesta_arrendamiento', $datosConDesbordamiento);
        $totalPaginas = $dompdf->getCanvas()->get_page_count();

        // El test confirma que Dompdf efectivamente detecta cuando el texto no cabe en 2 páginas
        $this->assertGreaterThan(
            2,
            $totalPaginas,
            'El sistema debe detectar que el contenido excesivo sobrepasa las 2 páginas permitidas.'
        );
    }

    /**
     * TEST 5: Endpoint API de preview de plantilla requiere autenticación
     * y responde con código 200 y content-type application/pdf a usuarios autorizados.
     */
    public function test_endpoint_preview_pdf_requiere_autenticacion_y_responde_pdf(): void
    {
        $plantilla = PlantillaDocumento::where('codigo', 'RESPUESTA_ARRENDAMIENTO')->firstOrFail();

        // 1. Sin autenticación -> 401 Unauthorized
        $responseSinAuth = $this->postJson("/api/plantillas-documentos/{$plantilla->id}/preview-pdf");
        $responseSinAuth->assertStatus(401);

        // 2. Con usuario Administrador -> 200 OK con Stream PDF
        $admin = User::role('Administrador')->first() ?? User::first();
        Sanctum::actingAs($admin);

        $responseConAuth = $this->post("/api/plantillas-documentos/{$plantilla->id}/preview-pdf");
        $responseConAuth->assertStatus(200);
        $this->assertStringContainsString('application/pdf', $responseConAuth->headers->get('content-type'));
    }

    /**
     * TEST 6: Endpoint API de preview de documento de cotización responde PDF.
     */
    public function test_endpoint_preview_cotizacion_genera_pdf_valido(): void
    {
        $admin = User::role('Administrador')->first() ?? User::first();
        Sanctum::actingAs($admin);

        $cotizacion = Cotizacion::first();
        if (!$cotizacion) {
            $this->markTestSkipped('No hay cotizaciones disponibles para probar el endpoint de cotización.');
        }

        $response = $this->post("/api/cotizaciones/{$cotizacion->id}/documentos/respuesta-arrendamiento/preview", [
            'cite' => '099',
            'fecha' => '2026-10-15',
            'del' => '2026-10-10',
            'plazo' => 'tres (3) días hábiles',
            'destinatario_nombre' => 'DR. ALBERTO ROJAS QUISPE',
            'destinatario_cargo_institucion' => 'GERENTE GENERAL - CORPORACIÓN ANDINA',
        ]);

        $response->assertStatus(200);
        $this->assertStringContainsString('application/pdf', $response->headers->get('content-type'));
    }

    /**
     * TEST 7: Verifica que al crear una nueva plantilla genérica / en blanco,
     * el sistema NO le inyecte ni herede los textos fijos de arrendamiento
     * (agradecimiento, formalización de alquiler o requisitos ajenos).
     */
    public function test_nueva_plantilla_no_hereda_textos_de_arrendamiento(): void
    {
        $admin = User::role('Administrador')->first() ?? User::first();
        Sanctum::actingAs($admin);

        // 1. Creamos una plantilla institucional personalizada/en blanco
        $codigoUnico = 'CIRCULAR_PRUEBA_' . time();
        $textoExclusivo = 'Por medio de la presente se notifica a todo el personal el nuevo rol de turnos de la feria.';

        $plantillaNueva = PlantillaDocumento::create([
            'titulo' => 'Circular Interna de Operaciones',
            'codigo' => $codigoUnico,
            'prefijo_cite' => 'MEFP/UCPP/CIRC N°',
            'activo' => true,
            'parametros_default' => [
                'telefono' => '77240445',
                'moscas' => 'TEST/AUTO',
            ],
            'contenido_estatico' => [
                'saludo' => 'Estimados funcionarios:',
                'parrafo_intro' => $textoExclusivo,
                'parrafos_adicionales' => [],
                'despedida' => 'Cordialmente,',
                'cargo_firma' => 'DIRECCIÓN DE OPERACIONES',
                'requisitos_legales_por_naturaleza' => [],
            ]
        ]);

        try {
            // 2. Solicitamos la vista previa en PDF del endpoint oficial
            $response = $this->post("/api/plantillas-documentos/{$plantillaNueva->id}/preview-pdf");
            $response->assertStatus(200);
            $this->assertStringContainsString('application/pdf', $response->headers->get('content-type'));

            // 3. Renderizamos directamente la vista para validar el contenido textual exacto
            $controller = new \App\Http\Controllers\PlantillaDocumentoController();
            $request = new \Illuminate\Http\Request();
            $html = view('documentos.documento_generico', [
                'titulo' => $plantillaNueva->titulo,
                'prefijo_cite' => $plantillaNueva->prefijo_cite,
                'cite' => '001',
                'anio' => '2026',
                'fecha_formateada' => '29 de noviembre de 2026',
                'saludo' => 'Estimados funcionarios:',
                'parrafo_intro' => $textoExclusivo,
                'despedida' => 'Cordialmente,',
                'cargo_firma' => 'DIRECCIÓN DE OPERACIONES',
            ])->render();

            // Aserciones negativas críticas: NO debe contener textos de arrendamiento
            $this->assertStringNotContainsString(
                'Agradeciendo la consideración del Campo Ferial Chuquiago Marka para la realización de su evento',
                $html,
                'Una plantilla nueva no debe heredar el párrafo de agradecimiento de arrendamiento.'
            );
            $this->assertStringNotContainsString(
                'formalizar el arrendamiento',
                $html,
                'Una plantilla nueva no debe heredar cláusulas de arrendamiento.'
            );
            $this->assertStringNotContainsString(
                'Servicio Plurinacional de Registro de Comercio (SEPREC)',
                $html,
                'Una plantilla nueva no debe arrastrar requisitos legales comerciales de arrendamiento.'
            );

            // Aserciones positivas: Debe contener sus propios textos limpios
            $this->assertStringContainsString('Circular Interna de Operaciones', $html);
            $this->assertStringContainsString('Estimados funcionarios:', $html);
            $this->assertStringContainsString($textoExclusivo, $html);
        } finally {
            // Limpieza de la base de datos
            $plantillaNueva->delete();
        }
    }

    /**
     * TEST 8: Endpoint de galería de imágenes retorna presets institucionales
     * oficiales para encabezados y fondos de agua.
     */
    public function test_endpoint_galeria_imagenes_retorna_presets_institucionales(): void
    {
        $admin = User::role('Administrador')->first() ?? User::first();
        Sanctum::actingAs($admin);

        $response = $this->getJson('/api/plantillas-documentos/galeria-imagenes');
        $response->assertStatus(200);

        $response->assertJsonStructure([
            'logos' => [
                '*' => ['id', 'nombre', 'url', 'tipo']
            ],
            'fondos_agua' => [
                '*' => ['id', 'nombre', 'url', 'tipo']
            ]
        ]);

        $contenido = $response->json();
        $this->assertNotEmpty($contenido['logos'], 'Debe retornar opciones de logos institucionales.');
        $this->assertNotEmpty($contenido['fondos_agua'], 'Debe retornar opciones de marcas de agua.');
    }

    /**
     * TEST 9: Endpoint de subida de imágenes almacena el archivo en disco
     * en storage público y retorna una URL limpia sin guardar Base64 en la base de datos.
     */
    public function test_endpoint_upload_imagen_guarda_archivo_limpio_en_storage(): void
    {
        \Illuminate\Support\Facades\Storage::fake('public');

        $admin = User::role('Administrador')->first() ?? User::first();
        Sanctum::actingAs($admin);

        $fakeImage = \Illuminate\Http\UploadedFile::fake()->image('escudo_prueba.png', 400, 400);

        $response = $this->postJson('/api/plantillas-documentos/upload-imagen', [
            'imagen' => $fakeImage,
            'tipo' => 'logo',
        ]);

        $response->assertStatus(201);
        $response->assertJsonStructure(['message', 'url', 'nombre', 'tipo']);

        $url = $response->json('url');
        $this->assertStringStartsWith('/storage/plantillas/logo/', $url, 'La URL retornada debe apuntar a la ruta pública de storage.');

        $nombreArchivo = $response->json('nombre');
        \Illuminate\Support\Facades\Storage::disk('public')->assertExists("plantillas/logo/{$nombreArchivo}");
    }

    /**
     * TEST 10: Plantilla de tipo informe técnico genera PDF con encabezado tabular
     * (A, VÍA, DE, REF, FECHA) y las secciones I a IV.
     */
    public function test_plantilla_informe_tecnico_genera_pdf_con_estructura_tabular_y_secciones(): void
    {
        $admin = User::role('Administrador')->first() ?? User::first();
        Sanctum::actingAs($admin);

        $plantillaInforme = PlantillaDocumento::create([
            'titulo' => 'Informe Técnico de Inspección de Pabellones',
            'codigo' => 'INFORME_TECNICO_TEST_' . time(),
            'prefijo_cite' => 'MEFP/UCPP/ UCFCM/INF N°',
            'activo' => true,
            'parametros_default' => [
                'telefono' => '77240445',
                'moscas' => 'INF/TEST',
            ],
            'contenido_estatico' => [
                'tipo_estructura' => 'informe_tecnico',
                'referencia' => 'EVALUACIÓN DE SISTEMAS ELÉCTRICOS PABELLÓN ROJO',
                'destinatario_nombre' => 'LIC. CARMEN ARCE',
                'destinatario_cargo_institucion' => 'JEFE DE UNIDAD ADMINISTRATIVA',
                'remitente_nombre' => 'ING. JORGE RAMÍREZ',
                'remitente_cargo' => 'RESPONSABLE DE INFRAESTRUCTURA',
                'via_nombre' => 'LIC. ROBERTO GÓMEZ',
                'via_cargo' => 'DIRECTOR GENERAL EJECUTIVO',
                'seccion_antecedentes' => 'En fecha 10 de octubre se realizó la inspección preliminar.',
                'seccion_analisis' => 'Se verificaron los transformadores y tableros principales encontrándose operables.',
                'seccion_conclusiones' => 'La red eléctrica se encuentra en condiciones óptimas para el evento.',
                'seccion_recomendaciones' => 'Se recomienda autorizar el encendido de los circuitos secundarios.',
                'cargo_firma' => 'RESPONSABLE DE INFRAESTRUCTURA',
                'institucion_firma' => 'Unidad de Coordinación de Programas y Proyectos - UCPP',
                'ministerio_firma' => 'Ministerio de Economía y Finanzas Públicas'
            ]
        ]);

        $response = $this->post("/api/plantillas-documentos/{$plantillaInforme->id}/preview-pdf");
        $response->assertStatus(200);
        $this->assertStringContainsString('application/pdf', $response->headers->get('content-type'));

        // Renderizamos la vista blade directamente para verificar la presencia de las secciones
        $html = view('documentos.documento_generico', [
            'tipo_estructura' => 'informe_tecnico',
            'referencia' => 'EVALUACIÓN DE SISTEMAS ELÉCTRICOS PABELLÓN ROJO',
            'destinatario_nombre' => 'LIC. CARMEN ARCE',
            'destinatario_cargo_institucion' => 'JEFE DE UNIDAD ADMINISTRATIVA',
            'remitente_nombre' => 'ING. JORGE RAMÍREZ',
            'remitente_cargo' => 'RESPONSABLE DE INFRAESTRUCTURA',
            'via_nombre' => 'LIC. ROBERTO GÓMEZ',
            'via_cargo' => 'DIRECTOR GENERAL EJECUTIVO',
            'seccion_antecedentes' => 'En fecha 10 de octubre se realizó la inspección preliminar.',
            'seccion_analisis' => 'Se verificaron los transformadores y tableros principales encontrándose operables.',
            'seccion_conclusiones' => 'La red eléctrica se encuentra en condiciones óptimas para el evento.',
            'seccion_recomendaciones' => 'Se recomienda autorizar el encendido de los circuitos secundarios.',
            'cargo_firma' => 'RESPONSABLE DE INFRAESTRUCTURA',
            'institucion_firma' => 'Unidad de Coordinación de Programas y Proyectos - UCPP',
            'ministerio_firma' => 'Ministerio de Economía y Finanzas Públicas',
            'prefijo_cite' => $plantillaInforme->prefijo_cite,
            'cite' => '001',
            'anio' => '2026',
            'fecha_formateada' => '29 de noviembre de 2026',
        ])->render();

        // Verificamos que contenga el título oficial, encabezado tabular y las 4 secciones
        $this->assertStringContainsString('INFORME TÉCNICO', $html);
        $this->assertStringContainsString('I. ANTECEDENTES', $html);
        $this->assertStringContainsString('II. ANÁLISIS / DESARROLLO TÉCNICO', $html);
        $this->assertStringContainsString('III. CONCLUSIONES', $html);
        $this->assertStringContainsString('IV. RECOMENDACIONES', $html);
        $this->assertStringContainsString('ING. JORGE RAMÍREZ', $html);
        $this->assertStringContainsString('LIC. ROBERTO GÓMEZ', $html);
        $this->assertStringContainsString('LIC. CARMEN ARCE', $html);

        // Limpieza
        $plantillaInforme->delete();
    }

    public function test_endpoint_html_a_pdf_genera_descarga_pdf(): void
    {
        $admin = User::role('Administrador')->first() ?? User::first();
        Sanctum::actingAs($admin);

        $payload = [
            'paginas_html' => [
                '<div class="text-left mb-3.5"><div>La Paz, 29 de noviembre de 2026</div><div class="font-bold">MEFP/UCPP/NE 001/2026</div></div><div>Señor: Manuel Salas</div>',
                '<div>Asimismo, para el saldo restante...</div><div class="mt-8"><p>Atentamente,</p></div>'
            ],
            'titulo' => 'Documento Canvas Oficial Test',
            'mostrar_fondo_agua' => true
        ];

        $response = $this->postJson('/api/plantillas-documentos/html-a-pdf', $payload);

        $response->assertStatus(200);
        $this->assertStringContainsString('application/pdf', $response->headers->get('content-type'));
        $this->assertNotEmpty($response->getContent());
    }
}

