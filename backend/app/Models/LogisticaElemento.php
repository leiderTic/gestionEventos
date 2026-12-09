<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/** Cantidad de cada elemento del catálogo que se entrega en el evento (con copia congelada del nombre). */
class LogisticaElemento extends Model
{
    protected $table = 'logistica_elementos';

    protected $fillable = ['logistica_evento_id', 'elemento_logistica_id', 'nombre', 'cantidad'];

    protected $casts = ['cantidad' => 'integer'];

    public function elemento()
    {
        return $this->belongsTo(ElementoLogistica::class, 'elemento_logistica_id');
    }
}
