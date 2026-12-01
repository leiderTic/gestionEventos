<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class VerificacionHabilitacion extends Model
{
    use HasFactory;

    protected $table = 'verificaciones_habilitacion';

    public const RESULTADO_HABILITADO = 'HABILITADO';
    public const RESULTADO_INHABILITADO = 'INHABILITADO';
    public const RESULTADO_OBSERVADO = 'OBSERVADO';

    public const RESULTADOS_VALIDOS = [
        self::RESULTADO_HABILITADO,
        self::RESULTADO_INHABILITADO,
        self::RESULTADO_OBSERVADO,
    ];

    protected $fillable = [
        'cotizacion_id',
        'plantilla_id',
        'cotizacion_documento_id',
        'usuario_id',
        'fecha_solicitud',
        'representante',
        'nit_ci',
        'telefono_contacto',
        'criterios_respuestas',
        'resultado',
        'justificacion',
        'bloqueado',
    ];

    protected $casts = [
        'fecha_solicitud' => 'date:Y-m-d',
        'criterios_respuestas' => 'array',
        'bloqueado' => 'boolean',
    ];

    public function cotizacion(): BelongsTo
    {
        return $this->belongsTo(Cotizacion::class, 'cotizacion_id');
    }

    public function plantilla(): BelongsTo
    {
        return $this->belongsTo(PlantillaDocumento::class, 'plantilla_id');
    }

    public function documento(): BelongsTo
    {
        return $this->belongsTo(CotizacionDocumento::class, 'cotizacion_documento_id');
    }

    public function usuario(): BelongsTo
    {
        return $this->belongsTo(User::class, 'usuario_id');
    }
}
