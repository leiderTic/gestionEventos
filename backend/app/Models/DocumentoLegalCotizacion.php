<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class DocumentoLegalCotizacion extends Model
{
    protected $table = 'documentos_legales_cotizacion';

    protected $fillable = [
        'cotizacion_id',
        'naturaleza_juridica_id',
        'requisito_legal_id',
        'requisito_nombre',
        'archivo_path',
        'nombre_archivo_original',
        'estado',
        'observaciones',
        'user_id',
    ];

    public function cotizacion()
    {
        return $this->belongsTo(Cotizacion::class);
    }

    public function naturalezaJuridica()
    {
        return $this->belongsTo(NaturalezaJuridica::class, 'naturaleza_juridica_id');
    }

    public function requisitoLegal()
    {
        return $this->belongsTo(RequisitoLegalNaturaleza::class, 'requisito_legal_id');
    }
}