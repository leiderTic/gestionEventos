<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/**
 * Datos que se escriben en la Logística interna del evento (1:1 con su documento de la cotización). Lo que sale del
 * expediente (evento, cliente, horarios del Acta) no se copia aquí: queda congelado en el snapshot del documento.
 */
class LogisticaEvento extends Model
{
    protected $table = 'logisticas_evento';

    protected $fillable = ['cotizacion_documento_id', 'registro_difusion', 'paneleria', 'parqueo_desde', 'parqueo_hasta', 'accesos'];

    protected $casts = [
        'registro_difusion' => 'boolean',
        'parqueo_desde' => 'datetime',
        'parqueo_hasta' => 'datetime',
    ];

    public function documento()
    {
        return $this->belongsTo(CotizacionDocumento::class, 'cotizacion_documento_id');
    }

    public function elementos()
    {
        return $this->hasMany(LogisticaElemento::class)->orderBy('id');
    }
}
