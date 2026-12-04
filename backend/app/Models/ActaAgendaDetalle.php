<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class ActaAgendaDetalle extends Model
{
    protected $table = 'acta_agenda_detalles';

    protected $fillable = [
        'acta_id',
        'agenda_item_id',
        'orden',
        'detalle_texto',
        'detalle_adicional',
    ];

    protected $casts = [
        'orden' => 'integer',
    ];

    public function acta()
    {
        return $this->belongsTo(Acta::class, 'acta_id');
    }

    public function itemCatalogo()
    {
        return $this->belongsTo(ActaAgendaItem::class, 'agenda_item_id');
    }
}
