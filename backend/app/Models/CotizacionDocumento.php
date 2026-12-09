<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;

class CotizacionDocumento extends Model
{
    use HasFactory;

    protected $table = 'cotizacion_documentos';

    protected $fillable = [
        'cotizacion_id',
        'plantilla_id',
        'codigo_tipo',
        'estado_id',
        'fecha',
        'cite',
        'del',
        'plazo',
        'telefono',
        'correo_electronico',
        'hoja_ruta',
        'moscas',
        'snapshot_datos',
        'pdf_path',
        'pdf_firmado_path',
        'fecha_firma',
        'bloqueado',
        'usuario_id',
    ];

    protected $casts = [
        'fecha' => 'date',
        'fecha_firma' => 'datetime',
        'bloqueado' => 'boolean',
        'snapshot_datos' => 'array',
    ];

    /** Un documento pertenece a la etapa en que se registró (un tipo puede repetirse en otra etapa). */
    protected static function booted(): void
    {
        static::creating(function (self $doc) {
            $doc->estado_id ??= Cotizacion::whereKey($doc->cotizacion_id)->value('estado_id');
        });
    }

    public function cotizacion(): BelongsTo
    {
        return $this->belongsTo(Cotizacion::class, 'cotizacion_id');
    }

    public function estado(): BelongsTo
    {
        return $this->belongsTo(Estado::class);
    }

    public function plantilla(): BelongsTo
    {
        return $this->belongsTo(PlantillaDocumento::class, 'plantilla_id');
    }

    public function usuario(): BelongsTo
    {
        return $this->belongsTo(User::class, 'usuario_id');
    }

    /** Contenido del Acta de Reunión Operativa cuando el documento es ACTA_REUNION_OPERATIVA. */
    public function acta(): HasOne
    {
        return $this->hasOne(Acta::class, 'cotizacion_documento_id');
    }

    /** Datos escritos del Informe de Cierre (INFORME_CIERRE). */
    public function informeCierre(): HasOne
    {
        return $this->hasOne(InformeCierre::class, 'cotizacion_documento_id');
    }

    /** Datos escritos de la Logística interna del evento (LOGISTICA_EVENTO). */
    public function logistica(): HasOne
    {
        return $this->hasOne(LogisticaEvento::class, 'cotizacion_documento_id');
    }

    /** Filas de horarios de la Nota Interna a Seguridad (NOTA_SEGURIDAD). */
    public function horariosSeguridad(): HasMany
    {
        return $this->hasMany(HorarioSeguridad::class, 'cotizacion_documento_id')->orderBy('orden');
    }

    /** Vehículos del Formulario de Registro de Vehículos (REGISTRO_VEHICULOS). */
    public function vehiculos(): HasMany
    {
        return $this->hasMany(VehiculoAutorizado::class, 'cotizacion_documento_id')->orderBy('orden');
    }
}
