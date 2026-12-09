<?php

namespace Database\Seeders;

use App\Models\Area;
use App\Models\Estado;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

/**
 * Catálogos de áreas institucionales (de los usuarios) y estados del expediente comercial (idempotente).
 * Los ids de estados son fijos y coinciden con su orden en el reglamento.
 */
class AreaEstadoSeeder extends Seeder
{
    public function run(): void
    {
        $areas = [
            'COMERCIAL' => 'Área Comercial',
            'UAF' => 'Tesorería y Finanzas (UAF)',
            'LEGAL' => 'Asesoría Jurídica',
            'JEFATURA' => 'Jefatura UCFCHM',
        ];

        foreach ($areas as $codigo => $nombre) {
            Area::updateOrCreate(['codigo' => $codigo], ['nombre' => $nombre, 'activo' => true]);
        }

        $estados = [
            [1, 'COTIZACION', 'Cotización', 'Solicitud, cotización y documentos firmados'],
            [2, 'VERIFICACION_UAF', 'Verificación UAF', 'Validación de bouchers y carga de C31 y Factura'],
            [3, 'REUNION_OPERATIVA', 'Acta', 'Acta de reunión operativa'],
            [4, 'EN_ESPERA', 'En espera', 'Saldo, garantía y Emisión de Factura de los nuevos depósitos'],
            [5, 'LIQUIDACION', 'Liquidación', 'Validación de los pagos restantes y carga de C31 y Factura'],
            [6, 'INFORME_INICIO', 'Informe de inicio', 'Informe de inicio del evento'],
            [7, 'REVISION_LEGAL', 'Revisión legal', 'Revisión del informe de inicio y Contrato Administrativo de Arrendamiento'],
            // Última etapa: Logística, Nota a Seguridad, Registro de vehículos, actas de entrega y devolución e Informe de cierre
            [8, 'MONTAJE_DESMONTAJE', 'Montaje y desmontaje', 'Logística del evento, entrega y devolución de ambientes e informe de cierre'],
            // Estado final: al subir firmado el Informe de Cierre
            [9, 'CONCLUIDO', 'Concluido', 'Evento cerrado con el Informe de Cierre firmado'],
        ];

        foreach ($estados as [$orden, $codigo, $nombre, $descripcion]) {
            // `id` no es asignable en masa: se fija aparte para que coincida con el orden
            $estado = Estado::find($orden) ?? new Estado();
            $estado->forceFill([
                'id' => $orden,
                'orden' => $orden,
                'codigo' => $codigo,
                'nombre' => $nombre,
                'descripcion' => $descripcion,
                'activo' => true,
            ])->save();
        }
        // La secuencia sigue al id más alto fijado a mano
        DB::statement("SELECT setval(pg_get_serial_sequence('estados', 'id'), (SELECT MAX(id) FROM estados))");

        Estado::limpiarCache();
    }
}
