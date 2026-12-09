<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/**
 * Datos que se escriben en el Informe de Cierre (1:1 con su documento de la cotización): cómo se desarrollaron
 * montaje, desmontaje y actas, daños, asistencia y la evaluación del cliente. Lo que sale del expediente (montos,
 * depósitos, contrato, fechas) queda congelado en el snapshot del documento.
 */
class InformeCierre extends Model
{
    protected $table = 'informes_cierre';

    protected $fillable = [
        'cotizacion_documento_id',
        'novedades',
        'detalle_montaje',
        'detalle_desmontaje',
        'detalle_acta_entrega',
        'detalle_acta_devolucion',
        'danos',
        'cantidad_visitantes',
        'cantidad_organizadores',
        'sugerencias',
    ];

    protected $casts = [
        'cantidad_visitantes' => 'integer',
        'cantidad_organizadores' => 'integer',
    ];

    public function documento()
    {
        return $this->belongsTo(CotizacionDocumento::class, 'cotizacion_documento_id');
    }

    public function evaluaciones()
    {
        return $this->hasMany(InformeCierreEvaluacion::class)->orderBy('id');
    }
}
