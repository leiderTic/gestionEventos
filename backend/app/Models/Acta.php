<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

/**
 * Contenido del Acta de Reunión Operativa. La fecha, quién la registró, el PDF firmado y el bloqueo
 * son de su documento (`cotizacion_documentos`, codigo_tipo ACTA_REUNION_OPERATIVA). Los temas de la agenda son texto fijo
 * de la plantilla y quedan solo en el html_canvas congelado.
 */
class Acta extends Model
{
    use HasFactory;

    protected $fillable = [
        'cotizacion_documento_id',
        'hora_inicio',
        'hora_fin',
        'lugar',
        'acuerdos_observaciones',
    ];

    public function documento()
    {
        return $this->belongsTo(CotizacionDocumento::class, 'cotizacion_documento_id');
    }

    public function condiciones()
    {
        return $this->hasMany(ActaCondicion::class, 'acta_id')->orderBy('orden');
    }

    public function asistentes()
    {
        return $this->hasMany(ActaAsistente::class, 'acta_id')->orderBy('orden');
    }
}
