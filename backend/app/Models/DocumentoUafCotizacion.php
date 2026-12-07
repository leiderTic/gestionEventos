<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class DocumentoUafCotizacion extends Model
{
    use HasFactory;

    protected $table = 'documentos_uaf_cotizacion';

    protected $fillable = [
        'cotizacion_id',
        'tipo_documento_uaf_id',
        'estado_id',
        'numero_documento',
        'archivo_path',
        'nombre_archivo_original',
        'estado',
        'user_id',
    ];

    protected $with = ['tipoDocumento'];

    public function tipoDocumento()
    {
        return $this->belongsTo(TipoDocumentoUaf::class, 'tipo_documento_uaf_id');
    }

    /** Revisión de UAF en que se cargó (Verificación UAF, Liquidación); `estado` es el estado del archivo. */
    public function etapa()
    {
        return $this->belongsTo(Estado::class, 'estado_id');
    }

    public function cotizacion()
    {
        return $this->belongsTo(Cotizacion::class, 'cotizacion_id');
    }

    public function user()
    {
        return $this->belongsTo(User::class, 'user_id');
    }
}
