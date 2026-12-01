<?php

namespace Tests\Feature;

use App\Models\Cotizacion;
use App\Models\CotizacionDocumento;
use App\Models\PlantillaDocumento;
use App\Models\User;
use App\Models\VerificacionHabilitacion;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class VerificacionHabilitacionTest extends TestCase
{
    use DatabaseTransactions;

    private function actingAsAdmin(): User
    {
        $user = User::role('Administrador')->first() ?? User::first();
        Sanctum::actingAs($user);
        return $user;
    }

    public function test_plantilla_verificacion_habilitacion_esta_registrada_con_criterios(): void
    {
        $plantilla = PlantillaDocumento::where('codigo', 'VERIFICACION_HABILITACION')->first();

        $this->assertNotNull($plantilla, 'La plantilla VERIFICACION_HABILITACION debe existir en BD.');
        $this->assertEquals('formulario_verificacion', $plantilla->contenido_estatico['tipo_estructura'] ?? null);
        $this->assertCount(4, $plantilla->contenido_estatico['criterios_verificacion'] ?? []);
        $this->assertCount(3, $plantilla->contenido_estatico['opciones_resultado'] ?? []);
    }

    public function test_endpoint_formulario_prellena_datos_desde_cotizacion(): void
    {
        $this->actingAsAdmin();
        $cotizacion = Cotizacion::with(['evento', 'clientes', 'tarifas.espacio'])->firstOrFail();

        $response = $this->getJson("/api/cotizaciones/{$cotizacion->id}/verificacion-habilitacion/formulario");

        $response->assertStatus(200)
            ->assertJsonStructure([
                'plantilla' => ['id', 'codigo', 'titulo', 'contenido_estatico'],
                'datos_cotizacion' => ['cotizacion_id', 'codigo', 'denominacion_evento', 'fechas_solicitadas', 'ambientes_solicitados', 'tipo_evento'],
                'valores_formulario' => ['fecha_solicitud', 'representante', 'nit_ci', 'telefono_contacto', 'criterios_respuestas', 'resultado', 'justificacion'],
            ]);

        $this->assertCount(4, $response->json('valores_formulario.criterios_respuestas'));
    }

    public function test_guardar_verificacion_exige_justificacion_si_es_inhabilitado_u_observado(): void
    {
        $this->actingAsAdmin();
        $cotizacion = Cotizacion::firstOrFail();

        $payload = [
            'fecha_solicitud' => '2026-11-30',
            'representante' => 'Lic. Rodrigo Canedo',
            'nit_ci' => '1020323023',
            'telefono_contacto' => '+591 73019284',
            'criterios_respuestas' => [
                ['numero' => 1, 'criterio' => 'Criterio 1', 'respuesta' => 'si'],
                ['numero' => 2, 'criterio' => 'Criterio 2', 'respuesta' => 'si'],
                ['numero' => 3, 'criterio' => 'Criterio 3', 'respuesta' => 'no'],
                ['numero' => 4, 'criterio' => 'Criterio 4', 'respuesta' => 'si'],
            ],
            'resultado' => 'INHABILITADO',
            'justificacion' => '',
        ];

        $response = $this->postJson("/api/cotizaciones/{$cotizacion->id}/verificacion-habilitacion", $payload);
        $response->assertStatus(422)->assertJsonValidationErrors(['justificacion']);
    }

    public function test_guardar_verificacion_persiste_en_tabla_dedicada_y_cotizacion_documentos(): void
    {
        $this->actingAsAdmin();
        $cotizacion = Cotizacion::firstOrFail();

        $payload = [
            'fecha_solicitud' => '2026-11-30',
            'representante' => 'Lic. Rodrigo Canedo',
            'nit_ci' => '1020323023',
            'telefono_contacto' => '+591 73019284',
            'criterios_respuestas' => [
                ['numero' => 1, 'criterio' => 'Existe disponibilidad de espacios en las fechas requeridas.', 'respuesta' => 'si'],
                ['numero' => 2, 'criterio' => 'Existen deudas pendientes.', 'respuesta' => 'no'],
                ['numero' => 3, 'criterio' => 'Se encuentra inhabilitado.', 'respuesta' => 'no'],
                ['numero' => 4, 'criterio' => 'Naturaleza compatible.', 'respuesta' => 'si'],
            ],
            'resultado' => 'HABILITADO',
            'justificacion' => 'Verificación completada conforme a reglamento.',
        ];

        $response = $this->postJson("/api/cotizaciones/{$cotizacion->id}/verificacion-habilitacion", $payload);
        $response->assertStatus(200)
            ->assertJsonPath('verificacion.resultado', 'HABILITADO')
            ->assertJsonPath('documento.codigo_tipo', 'VERIFICACION_HABILITACION');

        $this->assertDatabaseHas('verificaciones_habilitacion', [
            'cotizacion_id' => $cotizacion->id,
            'resultado' => 'HABILITADO',
            'representante' => 'Lic. Rodrigo Canedo Peñaranda',
        ]);

        $this->assertDatabaseHas('cotizacion_documentos', [
            'cotizacion_id' => $cotizacion->id,
            'codigo_tipo' => 'VERIFICACION_HABILITACION',
        ]);
    }

    public function test_confirmar_reserva_se_bloquea_cuando_verificacion_es_inhabilitado(): void
    {
        $this->actingAsAdmin();
        $cotizacion = Cotizacion::firstOrFail();

        // Simular documentos base cargados para aislar la regla de negocio de resultado INHABILITADO
        $cotizacion->update([
            'solicitud_arrendamiento_path' => 'cotizaciones/solicitud_test.pdf',
            'verificacion_habilitacion_path' => 'cotizaciones/verif_test.pdf',
        ]);

        VerificacionHabilitacion::updateOrCreate(
            ['cotizacion_id' => $cotizacion->id],
            [
                'fecha_solicitud' => '2026-11-30',
                'representante' => 'Test Rep',
                'nit_ci' => '123456',
                'criterios_respuestas' => [
                    ['numero' => 1, 'criterio' => 'C1', 'respuesta' => 'no'],
                ],
                'resultado' => 'INHABILITADO',
                'justificacion' => 'Deudas pendientes con UCPP.',
            ]
        );

        $response = $this->postJson("/api/cotizaciones/{$cotizacion->id}/confirmar-reserva", []);
        $response->assertStatus(422);
        $this->assertStringContainsString('INHABILITADO', $response->json('message'));
    }
}
