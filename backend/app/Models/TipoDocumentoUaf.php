<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/**
 * Catálogo de documentos financieros que carga UAF (C31, Factura, ...). Cuáles son obligatorios
 * para devolver el expediente a Comercial es un dato del catálogo.
 */
class TipoDocumentoUaf extends Model
{
    protected $table = 'tipos_documento_uaf';

    protected $fillable = ['codigo', 'nombre', 'nombre_corto', 'descripcion', 'obligatorio', 'orden', 'activo'];

    protected $casts = [
        'obligatorio' => 'boolean',
        'activo' => 'boolean',
    ];

    public static function activos()
    {
        return self::where('activo', true)->orderBy('orden')->get(['id', 'codigo', 'nombre', 'nombre_corto', 'descripcion', 'obligatorio']);
    }
}
