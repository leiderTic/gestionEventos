<?php

namespace Database\Seeders;

use App\Models\ActaActividadTipo;
use App\Models\ActaAgendaItem;
use Illuminate\Database\Seeder;

class ActaReunionCatalogoSeeder extends Seeder
{
    public function run(): void
    {
        $agendaItems = [
            [
                'orden' => 1,
                'codigo' => 'TIEMPO_MONTAJE',
                'detalle' => 'Especificaciones de tiempo de montaje y desmontaje.',
                'requiere_detalle_extra' => false,
            ],
            [
                'orden' => 2,
                'codigo' => 'PLANIMETRIA',
                'detalle' => 'Planimetría y distribución de espacios (en caso de incluir armado de panelería o escenarios, definir la fecha límite de remisión de la información).',
                'requiere_detalle_extra' => true,
            ],
            [
                'orden' => 3,
                'codigo' => 'SERVICIOS_ADICIONALES',
                'detalle' => 'Servicios adicionales y espacios de publicidad, si corresponde.',
                'requiere_detalle_extra' => false,
            ],
            [
                'orden' => 4,
                'codigo' => 'SERVICIOS_TERCEROS',
                'detalle' => 'Servicios contratados de terceros, durante el montaje, desarrollo y desmontaje, para apoyo logístico.',
                'requiere_detalle_extra' => false,
            ],
            [
                'orden' => 5,
                'codigo' => 'ALIMENTOS_BEBIDAS',
                'detalle' => 'Coordinar la ubicación de alimentos y bebidas para su expendio, si corresponde.',
                'requiere_detalle_extra' => false,
            ],
            [
                'orden' => 6,
                'codigo' => 'LIMPIEZA_BASURA',
                'detalle' => 'Coordinar el servicio de limpieza y recojo de basura del evento incluyendo las etapas de montaje y desmontaje.',
                'requiere_detalle_extra' => false,
            ],
            [
                'orden' => 7,
                'codigo' => 'SEGURIDAD_PRIVADA',
                'detalle' => 'Coordinar el servicio de seguridad física privada del evento, cuando corresponda.',
                'requiere_detalle_extra' => false,
            ],
            [
                'orden' => 8,
                'codigo' => 'SERVICIO_MEDICO',
                'detalle' => "Coordinar el servicio médico para primeros auxilios.\n- 1 a 1000 personas: Botiquín de primeros auxilios\n- 1001 a 2000 personas: 1 paramédico con equipo de emergencia\n- De 2001 personas en adelante: 1 paramédico, equipo de emergencia y 1 ambulancia debidamente equipada",
                'requiere_detalle_extra' => false,
            ],
            [
                'orden' => 9,
                'codigo' => 'PUNTOS_ELECTRICOS',
                'detalle' => 'Descripción de puntos eléctricos:',
                'requiere_detalle_extra' => true,
            ],
            [
                'orden' => 10,
                'codigo' => 'ESPECIFICACIONES_TECNICAS',
                'detalle' => 'Especificaciones técnicas de energía eléctrica, sistemas de sonido, proyección de video e imagen, iluminación artística y cualquier otro requerimiento necesario.',
                'requiere_detalle_extra' => false,
            ],
            [
                'orden' => 11,
                'codigo' => 'COBERTURA_EVENTO',
                'detalle' => 'Autorización de cobertura del evento.',
                'requiere_detalle_extra' => false,
            ],
            [
                'orden' => 12,
                'codigo' => 'PLACAS_VEHICULOS',
                'detalle' => 'Lista de placas de vehículos que serán autorizados para el ingreso al parqueo sin costo durante el evento incluyendo los días de montaje y desmontaje.',
                'requiere_detalle_extra' => false,
            ],
            [
                'orden' => 13,
                'codigo' => 'CUMPLIMIENTO_REGLAMENTO',
                'detalle' => 'Cumplimiento del Título II – Eventos y Participación; Capítulo VII Régimen Técnico Operativo del Reglamento Operativo del Campo Ferial Chuquiago Marka y del Título IV Régimen Sancionatorio, Reparación del Daño y Gestión de Cobranza y Protocolo de Ingreso, Montaje y Desmontaje Campo Ferial Chuquiago Marka (se remitirá de forma digital).',
                'requiere_detalle_extra' => false,
            ],
            [
                'orden' => 14,
                'codigo' => 'OTROS_TEMAS',
                'detalle' => 'Otros temas de acuerdo al presente reglamento y la logística propia del evento.',
                'requiere_detalle_extra' => false,
            ],
        ];

        foreach ($agendaItems as $item) {
            ActaAgendaItem::updateOrCreate(
                ['codigo' => $item['codigo']],
                array_merge($item, ['activo' => true])
            );
        }

        $actividades = [
            ['orden' => 1, 'codigo' => 'ENTREGA_AMBIENTES', 'nombre' => 'Entrega de ambientes'],
            ['orden' => 2, 'codigo' => 'MONTAJE', 'nombre' => 'Montaje (*)'],
            ['orden' => 3, 'codigo' => 'INGRESO_ORGANIZADORES', 'nombre' => 'Ingreso y salida de organizadores el día del evento (*)'],
            ['orden' => 4, 'codigo' => 'INGRESO_PUBLICO', 'nombre' => 'Ingreso y salida del público el día del evento (*)'],
            ['orden' => 5, 'codigo' => 'DESARROLLO_EVENTO', 'nombre' => 'Desarrollo del evento (*)'],
            ['orden' => 6, 'codigo' => 'DESMONTAJE', 'nombre' => 'Desmontaje (*)'],
            ['orden' => 7, 'codigo' => 'DEVOLUCION', 'nombre' => 'Devolución'],
        ];

        foreach ($actividades as $act) {
            ActaActividadTipo::updateOrCreate(
                ['codigo' => $act['codigo']],
                array_merge($act, ['activo' => true])
            );
        }
    }
}
