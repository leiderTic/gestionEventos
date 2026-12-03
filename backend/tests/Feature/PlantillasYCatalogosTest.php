<?php

namespace Tests\Feature;

use App\Models\Cliente;
use App\Models\Cotizacion;
use App\Models\Evento;
use App\Models\NaturalezaJuridica;
use App\Models\User;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class PlantillasYCatalogosTest extends TestCase
{
    use DatabaseTransactions;

    private function actingAsAdmin(): User
    {
        $user = User::role('Administrador')->first() ?? User::first();
        Sanctum::actingAs($user);
        \App\Models\SesionUsuario::firstOrCreate(
            ['user_id' => $user->id, 'activa' => true],
            ['ip_address' => '127.0.0.1', 'user_agent' => 'PHPUnit', 'login_at' => now()]
        );
        $sid = \App\Models\SesionUsuario::where('user_id', $user->id)->where('activa', true)->value('id');
        DB::unprepared("SET app.user_id = '{$user->id}'; SET app.sesion_id = '{$sid}'; SET app.ip_address = '127.0.0.1';");
        return $user;
    }

    public function test_eventos_tienen_plazos_de_formalizacion_definidos(): void
    {
        $feria = Evento::where('descripcion', 'Feria y Exposición')->firstOrFail();
        $corporativo = Evento::where('descripcion', 'Evento Corporativo')->firstOrFail();
        $social = Evento::where('descripcion', 'Evento Social')->firstOrFail();
        $conciertos = Evento::where('descripcion', 'Conciertos y Espectáculos')->firstOrFail();

        $this->assertEquals(7, $feria->plazo_formalizacion_dias);
        $this->assertEquals(3, $corporativo->plazo_formalizacion_dias);
        $this->assertEquals(3, $social->plazo_formalizacion_dias);
        $this->assertEquals(3, $conciertos->plazo_formalizacion_dias);
    }

    public function test_naturalezas_juridicas_catalogo_y_sincronizacion_en_cliente(): void
    {
        $this->assertCount(6, NaturalezaJuridica::all());

        $cliente = Cliente::create([
            'nombre' => 'Empresa Prueba Catálogo S.R.L.',
            'ci_nit' => '99887766',
            'tipo_cliente_id' => 1,
            'naturaleza_juridica' => 'Sociedad Civil',
        ]);

        $nat = NaturalezaJuridica::where('nombre', 'Sociedad Civil')->firstOrFail();
        $this->assertEquals($nat->id, $cliente->naturaleza_juridica_id);
        $this->assertEquals('e)', $cliente->naturalezaJuridicaCatalogo->inciso);
    }

    public function test_formulario_respuesta_prellena_7_dias_para_feria_y_3_para_corporativo(): void
    {
        $this->actingAsAdmin();
        $cotizacion = Cotizacion::firstOrFail();

        $feria = Evento::where('descripcion', 'Feria y Exposición')->firstOrFail();
        $cotizacion->update(['evento_id' => $feria->id]);

        $resFeria = $this->getJson("/api/cotizaciones/{$cotizacion->id}/documentos/respuesta-arrendamiento/formulario");
        $resFeria->assertStatus(200)
            ->assertJsonPath('valores_defecto.plazo_dias_evento', 7);

        $corp = Evento::where('descripcion', 'Evento Corporativo')->firstOrFail();
        $cotizacion->update(['evento_id' => $corp->id]);

        $resCorp = $this->getJson("/api/cotizaciones/{$cotizacion->id}/documentos/respuesta-arrendamiento/formulario");
        $resCorp->assertStatus(200)
            ->assertJsonPath('valores_defecto.plazo_dias_evento', 3);
    }

    public function test_verificacion_habilitacion_genera_pdf_stream_y_bloquea_tras_subir_firmado(): void
    {
        Storage::fake('public');
        $this->actingAsAdmin();
        $cotizacion = Cotizacion::firstOrFail();

        $htmlCanvas = '<div class="hoja-carta-fisica"><div class="cuerpo-contenido-hoja"><p>Verificación Test PDF</p></div></div>';

        $saveRes = $this->postJson("/api/cotizaciones/{$cotizacion->id}/verificacion-habilitacion", [
            'fecha_solicitud' => '2026-12-01',
            'criterios_respuestas' => [
                ['numero' => 1, 'criterio' => 'Disponibilidad', 'respuesta' => 'si'],
            ],
            'resultado' => 'HABILITADO',
            'justificacion' => 'Cumple requisitos.',
            'html_canvas' => $htmlCanvas,
        ]);

        $saveRes->assertStatus(200);
        $docId = $saveRes->json('documento.id');

        // 1. Verificar que el endpoint verPdf genere el PDF válido para miniatura/descarga
        $pdfRes = $this->get("/api/cotizaciones/{$cotizacion->id}/documentos/{$docId}/pdf");
        $pdfRes->assertStatus(200);
        $this->assertStringStartsWith('%PDF', $pdfRes->getContent());

        // 2. Subir PDF firmado bloquea el registro
        $fakePdf = UploadedFile::fake()->create('verificacion_firmada.pdf', 120, 'application/pdf');
        $uploadRes = $this->post("/api/cotizaciones/{$cotizacion->id}/documentos/verificacion-habilitacion/subir-firmado", [
            'pdf_firmado' => $fakePdf,
        ]);
        $uploadRes->assertStatus(200)
            ->assertJsonPath('documento.bloqueado', true);

        // 3. Intentar volver a editar/guardar debe ser rechazado con 422
        $retryRes = $this->postJson("/api/cotizaciones/{$cotizacion->id}/verificacion-habilitacion", [
            'fecha_solicitud' => '2026-12-01',
            'criterios_respuestas' => [
                ['numero' => 1, 'criterio' => 'Disponibilidad', 'respuesta' => 'no'],
            ],
            'resultado' => 'INHABILITADO',
            'justificacion' => 'Intento post-bloqueo.',
        ]);
        $retryRes->assertStatus(422);
    }

    public function test_plantilla_emision_factura_esta_registrada_y_genera_pdf(): void
    {
        $user = User::factory()->create();
        Sanctum::actingAs($user);

        $this->seed(\Database\Seeders\PlantillaDocumentoSeeder::class);

        $plantilla = \App\Models\PlantillaDocumento::where('codigo', 'EMISION_FACTURA')->first();
        $this->assertNotNull($plantilla);
        $this->assertEquals('emision_factura', $plantilla->contenido_estatico['tipo_estructura'] ?? null);
        $this->assertEquals('MEFP/UCPP/UCFCM/NI Nº', $plantilla->prefijo_cite);

        $html = '<div class="hoja-carta-fisica"><div class="cuerpo-contenido-hoja"><table class="tabla-nota-interna-oficial"><thead><tr><th>N°</th><th>BANCO UNION</th></tr></thead><tbody><tr><td>1</td><td>10000041434220</td></tr></tbody></table></div></div>';
        $res = $this->postJson('/api/plantillas-documentos/html-a-pdf', [
            'html' => $html,
            'titulo' => 'Emision_Factura_Prueba',
        ]);

        $res->assertStatus(200);
        $this->assertStringStartsWith('%PDF', $res->getContent());
    }

    public function test_requisitos_legales_naturaleza_y_subida_documento_legal(): void
    {
        $user = User::factory()->create();
        \Spatie\Permission\Models\Permission::firstOrCreate(['name' => 'cotizaciones.editar', 'guard_name' => 'web']);
        $user->givePermissionTo('cotizaciones.editar');
        Sanctum::actingAs($user);

        $this->seed(\Database\Seeders\NaturalezaJuridicaSeeder::class);

        $comercio = NaturalezaJuridica::where('codigo', 'COMERCIO')->first();
        $this->assertNotNull($comercio);
        $this->assertGreaterThanOrEqual(4, $comercio->requisitosLegales()->count());

        $cliente = Cliente::create([
            'nombre' => 'Empresa Legal Test S.R.L.',
            'ci_nit' => '99887766',
            'tipo_cliente_id' => 1,
            'naturaleza_juridica_id' => $comercio->id,
            'naturaleza_juridica' => $comercio->nombre,
        ]);

        $evento = Evento::create(['descripcion' => 'Evento Legal Test', 'plazo_formalizacion_dias' => 3]);
        $cotizacion = Cotizacion::create([
            'codigo' => 'COT-LEG-001',
            'correlativo' => 99,
            'user_id' => $user->id,
            'evento_id' => $evento->id,
            'fecha_ini' => '2026-12-10',
            'fecha_fin' => '2026-12-10',
            'monto_total' => 5000,
            'paso' => 1,
        ]);
        $cotizacion->clientes()->attach($cliente->id, ['estado' => true]);

        $getRes = $this->getJson("/api/cotizaciones/{$cotizacion->id}/documentos-legales");
        $getRes->assertStatus(200)
            ->assertJsonPath('naturaleza_juridica_id', $comercio->id);
        $requisitos = $getRes->json('requisitos');
        $this->assertCount(4, $requisitos);
        $primerReqId = $requisitos[0]['id'];

        $file = UploadedFile::fake()->create('seprec.pdf', 80, 'application/pdf');
        $postRes = $this->post("/api/cotizaciones/{$cotizacion->id}/documentos-legales", [
            'requisito_legal_id' => $primerReqId,
            'archivo' => $file,
        ]);
        $postRes->assertStatus(201)
            ->assertJsonPath('documento_legal.requisito_legal_id', $primerReqId)
            ->assertJsonPath('documento_legal.nombre_archivo_original', 'seprec.pdf')
            ->assertJsonPath('documento_legal.estado', 'CARGADO');
    }

    public function test_documentos_legales_prioriza_institucion_sobre_contacto_y_default_persona_natural(): void
    {
        $user = User::factory()->create();
        Sanctum::actingAs($user);
        $this->seed(\Database\Seeders\NaturalezaJuridicaSeeder::class);

        $comercio = NaturalezaJuridica::where('codigo', 'COMERCIO')->first();
        $personaNat = NaturalezaJuridica::where('codigo', 'PERSONA_NATURAL')->first();
        $evento = Evento::create(['descripcion' => 'Evento Dual Test', 'plazo_formalizacion_dias' => 3]);

        // Caso 1: Institución (Comercio) + Contacto (Persona Natural) -> debe pedir requisitos de la Institución
        $institucion = Cliente::create([
            'nombre' => 'Corporación Dual S.A.',
            'ci_nit' => '11223344',
            'tipo_cliente_id' => 1,
            'naturaleza_juridica_id' => $comercio->id,
        ]);
        $contacto = Cliente::create([
            'nombre' => 'Juan Contacto',
            'ci_nit' => '556677',
            'tipo_cliente_id' => 2,
            'cliente_id' => $institucion->id,
            'naturaleza_juridica_id' => $personaNat->id,
        ]);
        $cotInst = Cotizacion::create([
            'codigo' => 'COT-INST-001',
            'correlativo' => 101,
            'user_id' => $user->id,
            'evento_id' => $evento->id,
            'fecha_ini' => '2026-12-12',
            'fecha_fin' => '2026-12-12',
            'monto_total' => 4000,
            'paso' => 1,
        ]);
        $cotInst->clientes()->attach([$institucion->id => ['estado' => true], $contacto->id => ['estado' => true]]);

        $res1 = $this->getJson("/api/cotizaciones/{$cotInst->id}/documentos-legales");
        $res1->assertStatus(200)
            ->assertJsonPath('es_institucion', true)
            ->assertJsonPath('solicitante_tipo', 'INSTITUCION')
            ->assertJsonPath('naturaleza_juridica_id', $comercio->id);
        $this->assertCount(4, $res1->json('requisitos'));

        // Caso 2: Solo Persona (sin institución y sin naturaleza previa) -> debe pedir Persona Natural
        $personaSola = Cliente::create([
            'nombre' => 'María Sola',
            'ci_nit' => '998811',
            'tipo_cliente_id' => 2,
        ]);
        $cotPers = Cotizacion::create([
            'codigo' => 'COT-PERS-001',
            'correlativo' => 102,
            'user_id' => $user->id,
            'evento_id' => $evento->id,
            'fecha_ini' => '2026-12-14',
            'fecha_fin' => '2026-12-14',
            'monto_total' => 2000,
            'paso' => 1,
        ]);
        $cotPers->clientes()->attach($personaSola->id, ['estado' => true]);

        $res2 = $this->getJson("/api/cotizaciones/{$cotPers->id}/documentos-legales");
        $res2->assertStatus(200)
            ->assertJsonPath('es_institucion', false)
            ->assertJsonPath('solicitante_tipo', 'PERSONA')
            ->assertJsonPath('naturaleza_juridica_id', $personaNat->id);
        $this->assertCount(1, $res2->json('requisitos'));
    }
}
