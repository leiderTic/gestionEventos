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
}
