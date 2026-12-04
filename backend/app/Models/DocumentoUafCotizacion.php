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
        'tipo_documento',
        'numero_documento',
        'archivo_path',
        'nombre_archivo_original',
        'estado',
        'user_id',
    ];

    public function cotizacion()
    {
        return $this->belongsTo(Cotizacion::class, 'cotizacion_id');
    }

    public function user()
    {
        return $this->belongsTo(User::class, 'user_id');
    }
}
